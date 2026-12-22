<?php
require_once __DIR__.'/search.class.php';

/** Build and update FlazerSearch's own tables using the MODX 3 resource API. */
class FlazerSearchIndex {
    private $modx;
    private FlazerSearchEngine $db;
    private bool $staging;
    public function __construct($modx,string $suffix=''){$this->modx=$modx;$this->db=new FlazerSearchEngine($modx,$suffix);$this->staging=$suffix!=='';}
    private function lockName(): string{$database=(string)$this->modx->getOption('dbname',null,$this->modx->getOption('dbase'));return 'flazer-search3-'.substr(hash('sha256',$database.':'.(new FlazerSearchEngine($this->modx))->documents),0,24);}
    public function createTables(): void {
        $this->db->execute('CREATE TABLE IF NOT EXISTS `'.$this->db->documents.'` (
            resource INT UNSIGNED NOT NULL, language CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            title VARCHAR(255) NOT NULL, title_normalized TEXT NOT NULL, body MEDIUMTEXT NOT NULL,
            excerpt MEDIUMTEXT NOT NULL, content_hash CHAR(64) CHARACTER SET ascii NOT NULL,
            updated_at DATETIME NOT NULL, PRIMARY KEY(resource,language)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $this->db->execute('CREATE TABLE IF NOT EXISTS `'.$this->db->terms.'` (
            resource INT UNSIGNED NOT NULL, language CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            field ENUM(\'title\',\'body\') NOT NULL,
            term VARCHAR(96) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
            stem VARCHAR(96) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
            frequency SMALLINT UNSIGNED NOT NULL,
            PRIMARY KEY(resource,language,field,term),
            KEY language_term(language,term,resource), KEY language_stem(language,stem,resource)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }
    public function resource(int $id): void {
        if($this->staging){$this->writeResource($id);return;}
        if((int)$this->db->execute('SELECT GET_LOCK(?,15)',[$this->lockName()])->fetchColumn()!==1)throw new RuntimeException('Search index is busy; resource update was not indexed');
        try{$this->writeResource($id);}finally{$this->db->execute('SELECT RELEASE_LOCK(?)',[$this->lockName()]);}
    }
    private function writeResource(int $id): void {
        if($id<1)return;
        $resource=$this->modx->getObject(\MODX\Revolution\modResource::class,$id);$service=new FlazerSearch($this->modx);$documents=[];
        // Compute the complete replacement before touching live rows.
        if($resource)foreach($service->languages as $lang){$doc=$service->document($resource,$lang);if($doc)$documents[$lang]=$doc;}
        $this->modx->connect();$pdo=$this->modx->pdo;$owner=!$pdo->inTransaction();
        if($owner)$pdo->beginTransaction();else $pdo->exec('SAVEPOINT flazer_search_write');
        try{
            $this->db->execute('DELETE FROM `'.$this->db->terms.'` WHERE resource=:id',[':id'=>$id]);
            $this->db->execute('DELETE FROM `'.$this->db->documents.'` WHERE resource=:id',[':id'=>$id]);
            foreach($documents as $lang=>$doc){
                $normal=FlazerSearch::normalize($doc['title']);$hash=hash('sha256',FlazerSearchEngine::VERSION.json_encode($doc,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
                $this->db->execute('INSERT INTO `'.$this->db->documents.'` (resource,language,title,title_normalized,body,excerpt,content_hash,updated_at) VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP())',[$id,$lang,$doc['title'],$normal,$doc['text'],$doc['excerpt'],$hash]);
                foreach(['title'=>$doc['title'],'body'=>$doc['text']] as $field=>$text)foreach(array_count_values(FlazerSearchEngine::words($text)) as $word=>$frequency){$word=(string)$word;
                    $this->db->execute('INSERT INTO `'.$this->db->terms.'` (resource,language,field,term,stem,frequency) VALUES (?,?,?,?,?,?)',[$id,$lang,$field,$word,$this->db->stem($word,$lang),min(65535,$frequency)]);
                }
            }
            if($owner)$pdo->commit();else $pdo->exec('RELEASE SAVEPOINT flazer_search_write');
        }catch(Throwable $e){if($owner&&$pdo->inTransaction())$pdo->rollBack();elseif(!$owner)$pdo->exec('ROLLBACK TO SAVEPOINT flazer_search_write');throw $e;}
    }
    public function synchronize(): void {
        foreach($this->modx->getCollection(\MODX\Revolution\modResource::class) as $resource)$this->resource((int)$resource->id);
        $this->purgeMissing();
    }
    public function purgeMissing(): void {
        $resources=$this->modx->getTableName(\MODX\Revolution\modResource::class);
        foreach([$this->db->terms,$this->db->documents] as $table)$this->db->execute('DELETE i FROM `'.$table.'` i LEFT JOIN '.$resources.' r ON r.id=i.resource WHERE r.id IS NULL OR r.deleted=1 OR r.published=0 OR r.searchable=0 OR r.context_key<>\'web\'');
    }
    public function stats(): array {
        return $this->db->execute('SELECT d.language,COUNT(DISTINCT d.resource) AS resources,COUNT(t.term) AS terms FROM `'.$this->db->documents.'` d LEFT JOIN `'.$this->db->terms.'` t ON t.resource=d.resource AND t.language=d.language GROUP BY d.language ORDER BY d.language')->fetchAll(PDO::FETCH_ASSOC);
    }
    public function rebuild(): array {
        $lock=$this->lockName();
        if((int)$this->db->execute('SELECT GET_LOCK(?,0)',[$lock])->fetchColumn()!==1)throw new RuntimeException('A search rebuild is already running');
        try{
            $this->createTables();$suffix='_b_'.gmdate('ymdHis').'_'.bin2hex(random_bytes(2));$stage=new self($this->modx,$suffix);$stage->createTables();$stage->synchronize();$stats=$stage->stats();
            $old='_p_'.gmdate('ymdHis').'_'.bin2hex(random_bytes(2));
            // Swap documents and terms together, never exposing a half-filled index.
            $this->db->execute('RENAME TABLE `'.$this->db->documents.'` TO `'.$this->db->documents.$old.'`, `'.$stage->db->documents.'` TO `'.$this->db->documents.'`, `'.$this->db->terms.'` TO `'.$this->db->terms.$old.'`, `'.$stage->db->terms.'` TO `'.$this->db->terms.'`');
            return ['engine'=>FlazerSearchEngine::VERSION,'languages'=>$stats,'previous_suffix'=>$old];
        }finally{$this->db->execute('SELECT RELEASE_LOCK(?)',[$lock]);}
    }
}
