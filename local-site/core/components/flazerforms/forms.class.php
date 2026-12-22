<?php
class FlazerForms {
    public const VERSION='native-forms3-v1';
    public const ACTION_TTL=7200;
    public const MAX_ACTIONS=256;
    private $modx;
    private $messages;
    public function __construct($modx) { $this->modx=$modx;$this->messages=require __DIR__.'/messages.php'; }
    public function strings($lang) { return $this->messages[$lang]??$this->messages['en']; }
    private function translated($id,$lang) {
        $this->modx->getService('localizator3','localizator',MODX_CORE_PATH.'components/localizator3/model/localizator3/');
        return $this->modx->getObject(\localizator3\localizatorContent::class,['resource_id'=>$id,'key'=>$lang,'active'=>1]);
    }
    private function title($resource,$lang) { $translation=$this->translated($resource->id,$lang);return $translation&&$translation->pagetitle?$translation->pagetitle:$resource->pagetitle; }
    private function url($resource,$lang) {
        $language=$this->modx->getObject(\localizator3\localizatorLanguage::class,['key'=>$lang,'active'=>1]);
        $host=$language?$language->http_host:MODX_HTTP_HOST.'/';
        $base=preg_match('~^https?://~',$host)?$host:MODX_URL_SCHEME.$host;
        return rtrim($base,'/').'/'.($resource->id==$this->modx->getOption('site_start')?'':ltrim($resource->uri,'/'));
    }
    public function render($kind) {
        $kind=$kind==='callback'?'callback':'enquiry';
        $lang=$this->modx->getOption('cultureKey');if(!isset($this->messages[$lang]))$lang='en';
        $resource=$this->modx->resource;if(!$resource)return '';
        if(empty($_SESSION['flazer_forms_token']))$_SESSION['flazer_forms_token']=bin2hex(random_bytes(32));
        $props=[
            'formKind'=>$kind,'formLanguage'=>$lang,
            'boundResourceId'=>(int)$resource->id,'boundProductId'=>(int)$resource->template===4?(int)$resource->id:0,
            'formToken'=>$_SESSION['flazer_forms_token']
        ];
        $props['formAction']=$this->registerAction($props);
        $this->modx->regClientCSS(MODX_ASSETS_URL.'apps/css/forms.css');
        $this->modx->regClientScript(MODX_ASSETS_URL.'apps/js/forms.js');
        return $this->markup($props);
    }
    private function registerAction(array $props): string {
        $now=time();
        foreach($_SESSION['flazer_forms_actions']??[] as $key=>$entry){
            if(($entry['issuedAt']??0)<=$now-self::ACTION_TTL)unset($_SESSION['flazer_forms_actions'][$key]);
        }
        // Stable per page/kind/language/session: reloading one tab does not invalidate another.
        $action=hash('sha256',self::VERSION.json_encode($props,JSON_THROW_ON_ERROR));
        unset($_SESSION['flazer_forms_actions'][$action]);
        $_SESSION['flazer_forms_actions'][$action]=['issuedAt'=>$now,'props'=>$props];
        while(count($_SESSION['flazer_forms_actions'])>self::MAX_ACTIONS)array_shift($_SESSION['flazer_forms_actions']);
        return $action;
    }
    private function response(bool $success,string $message,array $data=[]): array {
        return ['success'=>$success,'message'=>$message,'data'=>$data?:new stdClass()];
    }
    public function submit(array $fields): array {
        $requestedLanguage=$fields['form_language']??null;
        $lang=is_string($requestedLanguage)&&isset($this->messages[$requestedLanguage])?$requestedLanguage:'en';
        $action=$fields['form_action']??null;
        $entry=is_string($action)&&preg_match('/^[a-f0-9]{64}$/D',$action)?($_SESSION['flazer_forms_actions'][$action]??null):null;
        if(($_SERVER['REQUEST_METHOD']??'')!=='POST'||!$entry||($entry['issuedAt']??0)<=time()-self::ACTION_TTL){
            return $this->response(false,$this->strings($lang)['expired']);
        }
        $props=$entry['props'];$lang=$props['formLanguage'];
        if($requestedLanguage!==$lang)return $this->response(false,$this->strings($lang)['expired']);
        // Only session-bound properties decide the language, kind, source and product.
        $props['fields']=$fields;
        return $this->process($props);
    }
    private function markup($props) {
        $lang=$props['formLanguage'];$s=$this->strings($lang);$kind=$props['formKind'];
        $resource=$this->modx->getObject('modResource',(int)$props['boundResourceId']);
        $product=(int)$props['boundProductId']?$this->modx->getObject('modResource',(int)$props['boundProductId']):null;
        $productTitle=$product?$this->title($product,$lang):'';
        $policyResource=$this->modx->getObject('modResource',13);$policyUrl=$this->url($policyResource,$lang);
        $formId='flazer-'.$kind.'-'.$resource->id;
        $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');};
        ob_start();include __DIR__.'/view.php';return ob_get_clean();
    }
    public function validate(array $fields,$kind,$lang) {
        $s=$this->strings($lang);$errors=[];$values=[];
        foreach(['name','phone','email','message','consent','date','time','now','company_website'] as $key){
            if(isset($fields[$key])&&!is_scalar($fields[$key])){$errors[$key]=$s['invalid'];$values[$key]='';}
            else {
                $values[$key]=trim((string)($fields[$key]??''));
                if(!mb_check_encoding($values[$key],'UTF-8')){$errors[$key]=$s['invalid'];$values[$key]='';}
            }
        }
        if(mb_strlen($values['name'])<2||mb_strlen($values['name'])>100||preg_match('/[\x00-\x1F\x7F]/u',$values['name']))$errors['name']=$s['nameError'];
        $digits=preg_replace('/\D/','',$values['phone']);
        if(strlen($values['phone'])>40||!preg_match('/^\+?[0-9 ()\-.]+$/D',$values['phone'])||strlen($digits)<7||strlen($digits)>15)$errors['phone']=$s['phoneError'];
        if($values['email']!==''&&(strlen($values['email'])>254||!filter_var($values['email'],FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$values['email'])))$errors['email']=$s['emailError'];
        if(mb_strlen($values['message'])>3000||strpos($values['message'],"\0")!==false)$errors['message']=$s['messageError'];
        if($values['consent']!=='1')$errors['consent']=$s['consentError'];
        if($values['company_website']!=='')$errors['company_website']=$s['invalid'];
        if($kind==='callback'){
            if($values['now']==='1'){$values['date']='';$values['time']='';}
            else {
                $zone=new DateTimeZone('Asia/Baku');$when=DateTimeImmutable::createFromFormat('!Y-m-d H:i',$values['date'].' '.$values['time'],$zone);
                if(!$when||$when->format('Y-m-d H:i')!==$values['date'].' '.$values['time']||$when<=new DateTimeImmutable('now',$zone)){$errors['date']=$s['scheduleError'];$errors['time']=$s['scheduleError'];}
            }
        }
        return [$values,$errors];
    }
    private function process($props): array {
        $lang=$props['formLanguage'];$s=$this->strings($lang);$fields=$props['fields'];
        if(!is_string($fields['form_token']??null)||empty($_SESSION['flazer_forms_token'])||!hash_equals($_SESSION['flazer_forms_token'],$fields['form_token'])||!hash_equals($props['formToken'],$fields['form_token']))return $this->response(false,$s['expired']);
        [$values,$errors]=$this->validate($fields,$props['formKind'],$lang);
        $pid=(int)$props['boundProductId'];
        if(!isset($fields['product_id'])||!is_scalar($fields['product_id'])||(string)$pid!==(string)$fields['product_id'])$errors['product_id']=$s['requestError'];
        if($errors)return $this->response(false,$s['invalid'],$errors);
        $resource=$this->modx->getObject('modResource',['id'=>(int)$props['boundResourceId'],'published'=>1,'deleted'=>0]);
        $product=$pid?$this->modx->getObject('modResource',['id'=>$pid,'template'=>4,'published'=>1,'deleted'=>0]):null;
        if(!$resource||($pid&&!$product))return $this->response(false,$s['requestError']);
        $fingerprint=hash('sha256',json_encode([$values,$pid,$lang,$props['formKind'],(int)$props['boundResourceId']]));
        $last=$_SESSION['flazer_forms_sent'][$fingerprint]??0;
        if($last&&time()-$last<60)return $this->response(true,$s['success']);
        $to=trim($this->modx->getOption('flazer_forms_to',null,''));
        $from=trim($this->modx->getOption('flazer_forms_from',null,$this->modx->getOption('emailsender')));
        if(!filter_var($to,FILTER_VALIDATE_EMAIL)||!filter_var($from,FILTER_VALIDATE_EMAIL))return $this->response(false,$s['failure']);
        $rows=[$s['kind']=>$s[$props['formKind']==='callback'?'callbackKind':'enquiry'],$s['name']=>$values['name'],$s['phone']=>$values['phone']];
        if($values['email']!=='')$rows[$s['email']]=$values['email'];
        if($values['message']!=='')$rows[$s['message']]=$values['message'];
        $productTitle=$product?$this->title($product,$lang):'';
        if($product){$rows[$s['product']]=$productTitle;$rows['Product ID']=(string)$pid;$rows['Product URL']=$this->url($product,$lang);}
        $rows[$s['source']]=$this->title($resource,$lang);$rows['URL']=$this->url($resource,$lang);$rows[$s['language']]=$lang;
        if($props['formKind']==='callback'){
            if($values['now']==='1')$rows[$s['callback']]=$s['now'];
            else {$rows[$s['date']]=$values['date'];$rows[$s['time']]=$values['time'];}
        }
        $rows[$s['consent']]=$lang==='ru'?'Да':($lang==='az'?'Bəli':($lang==='tr'?'Evet':'Yes'));
        $esc=function($v){return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');};
        $html='<html lang="'.$lang.'"><body><h1>'.$esc($s['subject']).'</h1><table>';$plain=$s['subject']."\n";
        foreach($rows as $label=>$value){$html.='<tr><th>'.$esc($label).'</th><td>'.nl2br($esc($value)).'</td></tr>';$plain.=$label.': '.$value."\n";}$html.='</table></body></html>';
        $mail=$this->modx->getService('mail','mail.modPHPMailer');
        if(!$mail)return $this->response(false,$s['failure']);
        try {
            $mail->reset();
            // This optional file exists only in the local checkout and is not part of the SQL migration.
            if(is_file(MODX_CORE_PATH.'config/forms.local.php')){
                $local=require MODX_CORE_PATH.'config/forms.local.php';
                if(($local['capture']??false)!==true||($local['host']??'')!=='127.0.0.1')throw new RuntimeException('Invalid local mail configuration');
                // MODX 3 renamed MAIL_SMTP_PREFIX to MAIL_SMTP_SECURE.
                $secureKey=defined('modMail::MAIL_SMTP_SECURE')?constant('modMail::MAIL_SMTP_SECURE'):modMail::MAIL_SMTP_PREFIX;
                $mail->set(modMail::MAIL_ENGINE,'smtp');$mail->set(modMail::MAIL_SMTP_HOSTS,'127.0.0.1');$mail->set(modMail::MAIL_SMTP_PORT,(int)$local['port']);$mail->set(modMail::MAIL_SMTP_AUTH,false);$mail->set($secureKey,'');$mail->set(modMail::MAIL_SMTP_AUTOTLS,false);$mail->set(modMail::MAIL_SMTP_TIMEOUT,5);
            }
            $mail->set(modMail::MAIL_FROM,$from);$mail->set(modMail::MAIL_FROM_NAME,'FLAZER');
            $mail->set(modMail::MAIL_SUBJECT,'FLAZER — '.$s['subject'].($product?' — '.$productTitle:''));
            $mail->set(modMail::MAIL_CHARSET,'UTF-8');$mail->set(modMail::MAIL_BODY,$html);$mail->set(modMail::MAIL_BODY_TEXT,$plain);$mail->setHTML(true);
            $mail->address('to',$to);if($values['email']!=='')$mail->address('reply-to',$values['email'],$values['name']);
            $sent=$mail->send();
        } catch(Throwable $error) { $sent=false;$this->modx->log(modX::LOG_LEVEL_ERROR,'[FlazerForms] Mail transport failed'); }
        $mail->reset();
        if(!$sent){$this->modx->log(modX::LOG_LEVEL_ERROR,'[FlazerForms] Enquiry not accepted by mail transport');return $this->response(false,$s['failure']);}
        $_SESSION['flazer_forms_sent'][$fingerprint]=time();
        foreach($_SESSION['flazer_forms_sent'] as $key=>$stamp)if(time()-$stamp>60)unset($_SESSION['flazer_forms_sent'][$key]);
        return $this->response(true,$s['success']);
    }
}

