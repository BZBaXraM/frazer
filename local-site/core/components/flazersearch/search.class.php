<?php
require_once __DIR__.'/engine.class.php';
class FlazerSearch {
    private $modx;private $documents=[];private $activeLanguages=null;
    public $languages=['en','ru','az','tr'];
    private $textTVs=['baseSliderTitle','baseSliderDesc','baseSliderBtn','baseSlider','clientsList','clientsStepTitle','clientsStep','contactList','companyTab','companyTabTile','companyList','serviceList'];
    public function __construct($modx){$this->modx=$modx;$modx->getService('localizator3','localizator',MODX_CORE_PATH.'components/localizator3/model/localizator3/');}
    public static function clean($text){
        $text=str_replace(['\\"','\\n'],['"',' '],(string)$text);
        $text=preg_replace('~<(script|style|iframe)\b[^>]*>.*?</\1>~si',' ',$text);
        $text=preg_replace('~\[\[.*?\]\]|\{[^{}]*\}~s',' ',$text);
        $text=preg_replace('~<[^>]*>~',' ',$text);
        return trim(preg_replace('/\s+/u',' ',html_entity_decode($text,ENT_QUOTES|ENT_HTML5,'UTF-8')));
    }
    public static function normalize($text){
        $text=self::clean($text);
        $text=strtr($text,['Ə'=>'e','ə'=>'e','İ'=>'i','ı'=>'i','I'=>'i','Ş'=>'s','ş'=>'s','Ç'=>'c','ç'=>'c','Ğ'=>'g','ğ'=>'g','Ö'=>'o','ö'=>'o','Ü'=>'u','ü'=>'u','Ё'=>'е','ё'=>'е']);
        $text=mb_strtolower($text,'UTF-8');$text=preg_replace('/[^\p{L}\p{N}\s]+/u',' ',$text);
        return trim(preg_replace('/\s+/u',' ',$text));
    }
    private function jsonText($value){
        $decoded=json_decode($value,true);if(!is_array($decoded))return self::clean($value);
        $text=[];foreach($decoded as $row)if(is_array($row))foreach(['title','desc'] as $key)if(isset($row[$key])&&is_string($row[$key]))$text[]=self::clean($row[$key]);
        return implode(' ',$text);
    }
    public function document($resource,$lang){
        $key=$resource->id.':'.$lang;if(array_key_exists($key,$this->documents))return $this->documents[$key];
        if($this->activeLanguages===null){$this->activeLanguages=[];foreach($this->modx->getCollection(\localizator3\localizatorLanguage::class,['active'=>1]) as $language)$this->activeLanguages[]=$language->key;}
        if(!in_array($lang,$this->languages,true)||!in_array($lang,$this->activeLanguages,true))return $this->documents[$key]=null;
        if(!$resource->published||$resource->deleted||!$resource->searchable||$resource->context_key!=='web'||!$resource->template||in_array((int)$resource->id,[5,20],true))return $this->documents[$key]=null;
        $row=$this->modx->getObject(\localizator3\localizatorContent::class,['resource_id'=>$resource->id,'key'=>$lang,'active'=>1]);if(!$row)return $this->documents[$key]=null;
        $title=self::clean($row->pagetitle);if($title==='')return $this->documents[$key]=null;$main=self::clean($row->content);$extras=[];
        foreach($this->modx->getCollection(\localizator3\locTemplateVarResource::class,['contentid'=>$resource->id,'key'=>$lang]) as $value){
            $tv=$this->modx->getObject('modTemplateVar',$value->tmplvarid);if(!$tv||!$tv->get('localizator3_enabled')||!in_array($tv->name,$this->textTVs,true))continue;
            $extras[]=$this->jsonText($value->value);
        }
        // The empty policy page should not be advertised as an available document.
        if((int)$resource->id===13&&$main==='')return $this->documents[$key]=null;
        $body=trim($main.' '.implode(' ',$extras));
        // SEO descriptions contain repeated site-wide boilerplate in this backup.
        // Search the actual page and block content instead of matching every page on it.
        return $this->documents[$key]=['title'=>$title,'text'=>trim($row->longtitle.' '.$row->introtext.' '.$body),'excerpt'=>$body?:self::clean($row->description)];
    }
    public function find($query,$lang){
        if(!is_string($query)||!mb_check_encoding($query,'UTF-8')||mb_strlen($query)>120)return [];
        $normal=self::normalize($query);if($normal==='')return [];
        $engine=new FlazerSearchEngine($this->modx);$found=$engine->search($normal,$lang);$results=[];
        foreach($found as $id=>$score){
            $resource=$this->modx->getObject('modResource',(int)$id);if(!$resource||!$resource->checkPolicy('view')||!$resource->checkPolicy('list'))continue;
            $doc=$this->document($resource,$lang);if(!$doc)continue;
            $results[]=['id'=>(int)$id,'title'=>$doc['title'],'text'=>$doc['excerpt'],'url'=>$this->url($resource,$lang),'score'=>$score];
        }
        return $results;
    }
    public function url($resource,$lang){
        $language=$this->modx->getObject(\localizator3\localizatorLanguage::class,['key'=>$lang,'active'=>1]);$host=$language?$language->http_host:MODX_HTTP_HOST.'/';
        return rtrim(preg_match('~^https?://~',$host)?$host:MODX_URL_SCHEME.$host,'/').'/'.($resource->id==$this->modx->getOption('site_start')?'':ltrim($resource->uri,'/'));
    }
    private function esc($value){return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
    private function language(){ $lang=$this->modx->getOption('cultureKey');return in_array($lang,$this->languages,true)?$lang:'en'; }
    public function form($header=false){
        $lang=$this->language();$all=require __DIR__.'/messages.php';$s=$all[$lang];$query=is_string($_GET['query']??null)?mb_substr($_GET['query'],0,120):'';
        $id=$header?'header-search-query':'page-search-query';$action=$this->url($this->modx->getObject('modResource',20),$lang);
        return '<form action="'.$this->esc($action).'" method="get" class="'.($header?'header-search__form':'flazer-search-form').'">'
            .'<label class="'.($header?'flazer-search-sr':'calc__label').'" for="'.$id.'">'.$this->esc($s['label']).'</label>'
            .'<input id="'.$id.'" type="search" name="query" maxlength="120" value="'.$this->esc($query).'" placeholder="'.$this->esc($s['label']).'">'
            .'<button type="submit" class="'.($header?'header-search__btn':'nmain-btn').'" aria-label="'.$this->esc($s['button']).'">'.($header?'':$this->esc($s['button'])).'</button></form>';
    }
    public function render(){
        $lang=$this->language();$all=require __DIR__.'/messages.php';$s=$all[$lang];$html=$this->form(false);
        $raw=$_GET['query']??'';
        if(!is_string($raw)||!mb_check_encoding($raw,'UTF-8')||mb_strlen($raw)>120)return $html.'<p class="search-state" role="status">'.$this->esc($s['invalid']).'</p>';
        $query=trim(preg_replace('/\s+/u',' ',$raw));$normal=self::normalize($query);$words=preg_split('/\s+/u',$normal,-1,PREG_SPLIT_NO_EMPTY);
        if(count($words)>8)return $html.'<p class="search-state" role="status">'.$this->esc($s['invalid']).'</p>';
        if($query==='')return $html.'<p class="search-state" role="status">'.$this->esc($s['hint']).'</p>';
        if(mb_strlen($normal)<3&&!preg_match('/^[0-9]{2,}$/D',$normal))return $html.'<p class="search-state" role="status">'.$this->esc($s['short']).'</p>';
        try{$results=$this->find($query,$lang);}catch(Throwable $e){$this->modx->log(modX::LOG_LEVEL_ERROR,'[FlazerSearch] Search failed');return $html.'<p class="search-state" role="status">'.$this->esc($s['error']).'</p>';}
        if(!$results)return $html.'<p class="search-state search-empty" role="status">'.$this->esc(sprintf($s['empty'],$query)).'</p>';
        $count=count($results);$perPage=10;$pages=(int)ceil($count/$perPage);$p=is_scalar($_GET['page']??null)?(int)$_GET['page']:1;$p=max(1,min($pages,$p));
        $html.='<p class="search-summary" role="status">'.$this->esc(sprintf($s['results'],$count,$query)).'</p><ol class="search-results" start="'.(($p-1)*$perPage+1).'">';
        foreach(array_slice($results,($p-1)*$perPage,$perPage) as $row){$text=$row['text'];$position=mb_stripos($text,$query);$start=$position===false?0:max(0,$position-60);
            if($start){$space=mb_strrpos(mb_substr($text,0,$start),' ');$start=$space===false?0:$space+1;}
            $excerpt=($start?'…':'').mb_substr($text,$start,240).(mb_strlen($text)>$start+240?'…':'');
            $html.='<li data-resource-id="'.$row['id'].'"><article><h2><a href="'.$this->esc($row['url']).'">'.$this->esc($row['title']).'</a></h2><p>'.$this->esc($excerpt).'</p></article></li>';
        }
        $html.='</ol>';
        if($pages>1){$action=$this->url($this->modx->getObject('modResource',20),$lang);$html.='<nav class="search-pages" aria-label="'.$this->esc($s['pagination']).'">';
            for($n=1;$n<=$pages;$n++)$html.=$n===$p?'<span aria-current="page">'.$n.'</span>':'<a href="'.$this->esc($action.'?'.http_build_query(['query'=>$query,'page'=>$n])).'">'.$n.'</a>';
            $html.='</nav>';
        }
        return $html;
    }
}
