<?php
require_once __DIR__.'/vendor/autoload.php';

/** A language-isolated inverted index, without a MODX 2 extra. */
class FlazerSearchEngine {
    public const VERSION='flazer-search3-snowball4-v1';
    private $modx;
    private array $stemmers=[];
    public string $documents;
    public string $terms;

    public function __construct($modx,string $suffix='') {
        $this->modx=$modx;$prefix=(string)$modx->getOption('table_prefix');
        if(!preg_match('/^[a-zA-Z0-9_]+$/D',$prefix)||!preg_match('/^[a-zA-Z0-9_]*$/D',$suffix))throw new RuntimeException('Invalid search table prefix');
        $this->documents=$prefix.'flazer_search3_documents'.$suffix;
        $this->terms=$prefix.'flazer_search3_terms'.$suffix;
        if(strlen($this->documents)>64||strlen($this->terms)>64)throw new RuntimeException('Search table identifier exceeds MySQL limit');
    }
    public function execute(string $sql,array $params=[]): PDOStatement {
        $stmt=$this->modx->prepare($sql);
        if(!$stmt||!$stmt->execute($params))throw new RuntimeException('Search database operation failed');
        return $stmt;
    }
    public static function words(string $text): array {
        $tokens=preg_split('/\s+/u',FlazerSearch::normalize($text),-1,PREG_SPLIT_NO_EMPTY);
        return array_values(array_filter($tokens,static fn($word)=>mb_strlen($word)>=2&&mb_strlen($word)<=96));
    }
    public function stem(string $word,string $lang): string {
        if(!in_array($lang,['ru','en'],true)||!preg_match('/\p{L}/u',$word))return $word;
        if(!isset($this->stemmers[$lang]))$this->stemmers[$lang]=\Wamania\Snowball\StemmerFactory::create($lang);
        return $this->stemmers[$lang]->stem($word);
    }
    public function search(string $query,string $lang): array {
        if(!in_array($lang,['en','ru','az','tr'],true)||!mb_check_encoding($query,'UTF-8')||mb_strlen($query)>120)return [];
        $all=preg_split('/\s+/u',FlazerSearch::normalize($query),-1,PREG_SPLIT_NO_EMPTY);
        if(count($all)>8)return [];
        foreach($all as $word)if(mb_strlen($word)>96)return [];
        $words=array_values(array_unique(self::words($query)));if(!$words)return [];$scores=null;
        $clauses=[];$params=[':language'=>$lang];$stems=[];
        foreach($words as $n=>$word){$stems[$n]=$this->stem($word,$lang);$clauses[]='(t.term=:word'.$n.' OR t.stem=:stem'.$n.' OR t.term LIKE :prefix'.$n.')';$params[':word'.$n]=$word;$params[':stem'.$n]=$stems[$n];$params[':prefix'.$n]=mb_strlen($word)>=3?$word.'%':$word;}
        // One statement reads both tables from the same index generation during a swap.
        $rows=$this->execute('SELECT t.resource,t.field,t.term,t.stem,t.frequency,d.title_normalized FROM `'.$this->terms.'` t INNER JOIN `'.$this->documents.'` d ON d.resource=t.resource AND d.language=t.language WHERE t.language=:language AND ('.implode(' OR ',$clauses).')',$params)->fetchAll(PDO::FETCH_ASSOC);
        foreach($words as $n=>$word){$stem=$stems[$n];$matches=[];
            foreach($rows as $row){
                if($row['term']!==$word&&$row['stem']!==$stem&&!(mb_strlen($word)>=3&&str_starts_with($row['term'],$word)))continue;
                $quality=$row['term']===$word?1.0:($row['stem']===$stem?0.85:0.55);
                $score=$quality*($row['field']==='title'?10.0:1.0)*(1+log(1+min(5,(int)$row['frequency'])));
                $id=(int)$row['resource'];$matches[$id]=max($matches[$id]??0,$score);
            }
            if($scores===null)$scores=$matches;
            else foreach($scores as $id=>$score){if(isset($matches[$id]))$scores[$id]+=$matches[$id];else unset($scores[$id]);}
            if(!$scores)return [];
        }
        $normal=FlazerSearch::normalize($query);
        $titles=array_column($rows,'title_normalized','resource');
        foreach($scores as $id=>&$score){$title=$titles[$id]??'';if($title===$normal)$score+=100;elseif(mb_strpos($title,$normal)!==false)$score+=30;}
        unset($score);uksort($scores,static function($a,$b)use($scores){return ($scores[$b]<=>$scores[$a])?:((int)$a<=>(int)$b);});
        return $scores;
    }
}
