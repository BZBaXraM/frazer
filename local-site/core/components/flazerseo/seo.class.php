<?php
class FlazerSeo {
    private $modx;private $languages;private $resources;private $translations=[];
    public function __construct($modx){$this->modx=$modx;$modx->getService('localizator3','localizator',MODX_CORE_PATH.'components/localizator3/model/localizator3/');}
    private function esc($value){return htmlspecialchars((string)$value,ENT_QUOTES|ENT_XML1|ENT_SUBSTITUTE,'UTF-8');}
    public function base(){
        $base=rtrim((string)$this->modx->getOption('flazer_seo_base_url',null,''),'/').'/';$parts=parse_url($base);
        if(!$parts||!in_array($parts['scheme']??'',['http','https'],true)||empty($parts['host'])||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment'])||($parts['path']??'/')!=='/')throw new RuntimeException('Configure an absolute root flazer_seo_base_url');
        return $base;
    }
    public function indexing(){
        $host=strtolower(parse_url($this->base(),PHP_URL_HOST));
        return (bool)$this->modx->getOption('flazer_seo_indexing_enabled',null,false)&&!in_array($host,['localhost','127.0.0.1','::1'],true)&&!preg_match('/\.(test|localhost)$/',$host);
    }
    public function languages(){
        if($this->languages===null){$this->languages=[];foreach($this->modx->getCollection(\localizator3\localizatorLanguage::class,['active'=>1]) as $row)if(in_array($row->key,['az','en','ru','tr'],true))$this->languages[$row->key]=$row;}
        return $this->languages;
    }
    public function lang(){ $lang=$this->modx->getOption('cultureKey');return isset($this->languages()[$lang])?$lang:'az'; }
    public function url($resource,$lang){return $this->base().($lang==='az'?'':$lang.'/').((int)$resource->id===(int)$this->modx->getOption('site_start',null,1)?'':ltrim($resource->uri,'/'));}
    private function translation($id,$lang){$key=$id.':'.$lang;if(!array_key_exists($key,$this->translations))$this->translations[$key]=$this->modx->getObject(\localizator3\localizatorContent::class,['resource_id'=>$id,'key'=>$lang,'active'=>1]);return $this->translations[$key];}
    public function indexable($resource,$lang){
        if(!$resource||!$resource->published||$resource->deleted||$resource->context_key!=='web'||!$resource->template||in_array((int)$resource->id,[5,20],true))return false;
        $row=$this->translation($resource->id,$lang);if(!$row||trim($row->pagetitle)==='')return false;
        if((int)$resource->id===13&&trim(html_entity_decode(strip_tags($row->content??''),ENT_QUOTES,'UTF-8'))==='')return false;
        return $resource->checkPolicy('view')&&$resource->checkPolicy('list');
    }
    private function variants($resource){$out=[];foreach($this->languages() as $lang=>$row)if($this->indexable($resource,$lang))$out[$lang]=$this->url($resource,$lang);return $out;}
    public function alternates($resource){
        $urls=$this->variants($resource);if(!$urls)return ''; $out='';
        foreach($urls as $lang=>$url)$out.='<link rel="alternate" hreflang="'.$lang.'" href="'.$this->esc($url).'">'."\n";
        $default=$urls['az']??reset($urls);return $out.'<link rel="alternate" hreflang="x-default" href="'.$this->esc($default).'">'."\n";
    }
    private function searchQuery(){
        $query=[];if(is_string($_GET['query']??null)&&mb_check_encoding($_GET['query'],'UTF-8')){$text=trim(preg_replace('/\s+/u',' ',$_GET['query']));if($text!==''&&mb_strlen($text)<=120)$query['query']=$text;}
        if(isset($_GET['page'])&&is_scalar($_GET['page'])&&ctype_digit((string)$_GET['page'])&&(int)$_GET['page']>1)$query['page']=(int)$_GET['page'];
        return $query;
    }
    public function head(){
        $r=$this->modx->resource;if(!$r)return '';$lang=$this->lang();$allowed=$this->indexing()&&$this->indexable($r,$lang);
        $out='<meta name="robots" content="'.($allowed?'index,follow':'noindex,follow').'">'."\n";
        // An error response has no canonical to the error page or to the requested missing URL.
        if((int)$r->id===5||http_response_code()===404)return $out;
        $url=$this->url($r,$lang);if((int)$r->id===20&&$query=$this->searchQuery())$url.='?'.http_build_query($query,'','&',PHP_QUERY_RFC3986);
        $out.='<link rel="canonical" href="'.$this->esc($url).'">'."\n";
        return $out.$this->alternates($r);
    }
    public function headers(){
        $r=$this->modx->resource;if(!$r)return;
        if((int)$r->id===5)http_response_code(404);
        if(!$this->indexing()||!$this->indexable($r,$this->lang())||(int)$r->id===5)header('X-Robots-Tag: noindex, follow',true);
    }
    public function robots(){
        $out="User-agent: *\n";
        if(!$this->indexing())$out.="Disallow: /\n";
        else $out.="Disallow: /manager/\nDisallow: /core/\nDisallow: /connectors/\nDisallow: /_qa/\nDisallow: /assets/apps/forms-action.php\nDisallow: /assets/apps/ai-assistant.php\n";
        return $out."\nSitemap: ".$this->base()."sitemap.xml\n";
    }
    public function sitemapEntries(){
        $out='';$query=$this->modx->newQuery('modResource',['published'=>1,'deleted'=>0,'context_key'=>'web']);$query->sortby('id','ASC');
        foreach($this->modx->getCollection('modResource',$query) as $r){$urls=$this->variants($r);if(!$urls)continue;$default=$urls['az']??reset($urls);
            foreach($urls as $url){$out.='  <url><loc>'.$this->esc($url).'</loc>';
                foreach($urls as $lang=>$alternate)$out.='<xhtml:link rel="alternate" hreflang="'.$lang.'" href="'.$this->esc($alternate).'"/>';
                $out.='<xhtml:link rel="alternate" hreflang="x-default" href="'.$this->esc($default).'"/></url>'."\n";
            }
        }
        // Localizator has no reliable per-translation edit timestamp. Do not invent lastmod.
        return $out;
    }
    public function sitemap(){return '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n".$this->sitemapEntries().'</urlset>'."\n";}
    public function menu($tpl){
        $r=$this->modx->resource;if(!$r)return '';
        if((int)$r->id===5)$r=$this->modx->getObject('modResource',(int)$this->modx->getOption('site_start',null,1));
        $pdo=$this->modx->getService('pdoTools');$out='';$query=(int)$r->id===20?$this->searchQuery():[];
        foreach($this->languages() as $lang=>$row){if(!$this->translation($r->id,$lang))continue;$url=$this->url($r,$lang);if($query)$url.='?'.http_build_query($query,'','&',PHP_QUERY_RFC3986);
            $out.=$pdo->getChunk($tpl,['cultureKey'=>$lang,'active'=>$lang===$this->lang()?'active':'','url'=>$this->esc($url)]);
        }return $out;
    }
    private function redirect($url){
        if(strpbrk($url,"\r\n")!==false)throw new RuntimeException('Invalid redirect');
        header('Location: '.$url,true,301);@session_write_close();exit;
    }
    private function output($text,$type){header('Content-Type: '.$type.'; charset=UTF-8');if(!$this->indexing())header('X-Robots-Tag: noindex, follow');@session_write_close();if(($_SERVER['REQUEST_METHOD']??'GET')!=='HEAD')echo $text;exit;}
    private function missingRoute($lang){
        // Let Localizator initialize the language before the normal missing-page flow.
        unset($_GET['id'],$_REQUEST['id']);
        $_REQUEST['q']=$_GET['q']=($lang==='az'?'':$lang.'/').'__flazer_invalid_resource_id__';
    }
    public function route(){
        if($this->modx->context->key!=='web'||(defined('MODX_API_MODE')&&MODX_API_MODE))return;
        $raw=explode('?',$_SERVER['REQUEST_URI']??'/',2)[0];$path=rawurldecode($raw);
        if(!mb_check_encoding($path,'UTF-8')||preg_match('/[\x00-\x1f\x7f]/',$path)){$this->modx->sendErrorPage();return;}
        $clean=preg_replace('~/+~','/',$path);$parts=explode('/',trim($clean,'/'));$lang='az';
        if(isset($parts[0])&&isset($this->languages()[strtolower($parts[0])])){$lang=strtolower(array_shift($parts));}
        $slug=trim(implode('/',$parts),'/');$lookup=mb_strtolower($slug,'UTF-8');
        if(preg_match('~^(manager|connectors|assets|core|_qa)(/|$)~i',$lookup))return;
        $method=$_SERVER['REQUEST_METHOD']??'GET';if(!in_array($method,['GET','HEAD'],true))return;
        $special=in_array($lookup,['robots.txt','sitemap.xml'],true);
        $id=null;
        $map=is_file(__DIR__.'/redirects.json')?json_decode(file_get_contents(__DIR__.'/redirects.json'),true):[];
        if($lookup===''||in_array($lookup,['index','index.html','index.php'],true))$id=(int)$this->modx->getOption('site_start',null,1);
        if(isset($map[$lookup]))$id=(int)$map[$lookup];
        if($id===null&&!$special){$q=$this->modx->newQuery('modResource',['published'=>1,'deleted'=>0,'context_key'=>'web']);$q->where(['uri'=>$slug,'OR:uri:='=>$slug.'/']);$r=$this->modx->getObject('modResource',$q);if($r)$id=(int)$r->id;}
        $publicQuery=$_GET;unset($publicQuery['q']);
        $hadId=array_key_exists('id',$publicQuery);$legacyEntry=in_array($lookup,['','index.php'],true);
        if($hadId){
            if($legacyEntry){
                if(!is_scalar($publicQuery['id'])||!ctype_digit((string)$publicQuery['id'])){$this->missingRoute($lang);return;}
                $id=(int)$publicQuery['id'];
            }
            unset($publicQuery['id'],$_GET['id'],$_REQUEST['id']);
        }
        $resource=$id?$this->modx->getObject('modResource',['id'=>$id,'published'=>1,'deleted'=>0,'context_key'=>'web']):null;
        if($resource&&(!$resource->template||!$this->translation($id,$lang)))$resource=null;
        $base=$this->base();$origin=parse_url($base);$expectedHost=$origin['host'].(isset($origin['port'])?':'.$origin['port']:'');
        $currentHost=strtolower($_SERVER['HTTP_HOST']??'');$currentScheme=(!empty($_SERVER['HTTPS'])&&strtolower((string)$_SERVER['HTTPS'])!=='off')?'https':'http';
        $originWrong=$currentHost!==strtolower($expectedHost)||$currentScheme!==$origin['scheme'];
        if($special){$target=$base.$lookup;if($raw!=='/'.$lookup||$originWrong||$publicQuery)$this->redirect($target);if($lookup==='robots.txt')$this->output($this->robots(),'text/plain');$this->output($this->sitemap(),'application/xml');}
        if($resource){$target=$this->url($resource,$lang);$targetPath=parse_url($target,PHP_URL_PATH);if($publicQuery)$target.='?'.http_build_query($publicQuery,'','&',PHP_QUERY_RFC3986);
            if($raw!==$targetPath||$originWrong||$hadId)$this->redirect($target);
        } elseif($originWrong){$target=$base.ltrim($clean,'/');if($publicQuery)$target.='?'.http_build_query($publicQuery,'','&',PHP_QUERY_RFC3986);$this->redirect($target);}
        if($hadId&&$legacyEntry&&!$resource){$this->missingRoute($lang);return;}
        // Ensure Localizator can read the route even for the root URL on Apache.
        $_REQUEST['q']=$_GET['q']=ltrim($path,'/');
    }
}
