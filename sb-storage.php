<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

/**
 * Site-scoped storage for operations the public WordPress APIs cannot perform
 * atomically. No caller-supplied SQL, table names or user IDs for authorization.
 * A new instance resolves the CURRENT site's tables after switch_to_blog().
 * The live read paths (ownership, deletion, recovery) never reuse cached answers.
 */
function sb_storage(): SB_Site_Storage {
    global $wpdb;
    return new SB_Site_Storage($wpdb);
}

final class SB_Site_Storage {
    private const LOCKS=[
        'smartbeaver_upgrade_lock',
        'smartbeaver_sb_care_lease',
        'smartbeaver_sb_manual_cache_lease',
    ];

    public function __construct(private \wpdb $connection){}

    public function claim(string $key,string $value): bool {
        if(!in_array($key,self::LOCKS,true)||$value==='')return false;
        // A duplicate must not update a competing request's lock.
        $written=$this->connection->query($this->connection->prepare(
            "INSERT IGNORE INTO %i (option_name,option_value,autoload) VALUES (%s,%s,'off')",
            $this->connection->options,$key,$value
        ));
        wp_cache_delete_multiple([$key,'notoptions'],'options');
        return $written===1;
    }

    public function release(string $key,string $stamp): bool {
        if(!in_array($key,self::LOCKS,true)||$stamp==='')return false;
        // Collations are often case insensitive. Require the exact owner token.
        $gone=$this->connection->query($this->connection->prepare(
            'DELETE FROM %i WHERE option_name=%s AND HEX(option_value)=HEX(%s)',
            $this->connection->options,$key,$stamp
        ));
        wp_cache_delete($key,'options');
        return $gone===1;
    }

    public function advancePurge(string $from,string $to): bool {
        $key='smartbeaver_sb_manual_cache_lease';
        if($to===''||$from===''||$from===$to)return false;
        $changed=$this->connection->query($this->connection->prepare(
            'UPDATE %i SET option_value=%s WHERE option_name=%s AND HEX(option_value)=HEX(%s)',
            $this->connection->options,$to,$key,$from
        ));
        wp_cache_delete($key,'options');
        return $changed===1;
    }

    public function updateMime(int $id,string $expected,string $next): bool {
        if($id<1||$next===''||$expected===$next)return false;
        $changed=$this->connection->update($this->connection->posts,['post_mime_type'=>$next],
            ['ID'=>$id,'post_type'=>'attachment','post_mime_type'=>$expected]);
        clean_post_cache($id);
        return $changed===1;
    }

    public function fillEmptyMetadata(int $id,$previous,$replacement): bool {
        if($id<1||!empty($previous)||!is_array($replacement))return false;
        $changed=$this->connection->query($this->connection->prepare(
            'UPDATE %i SET meta_value=%s WHERE post_id=%d AND meta_key=%s AND HEX(meta_value)=HEX(%s)',
            $this->connection->postmeta,maybe_serialize($replacement),$id,'_wp_attachment_metadata',maybe_serialize($previous)
        ));
        wp_cache_delete($id,'post_meta');
        return $changed===1;
    }

    public function replaceContent(\WP_Post $post,string $new): bool {
        if($post->ID<1||$post->post_password!==''||!current_user_can('edit_post',$post->ID))return false;
        $changed=$this->connection->query($this->connection->prepare(
            "UPDATE %i SET post_content=%s,post_modified=%s,post_modified_gmt=%s
             WHERE ID=%d AND post_type=%s AND post_status=%s AND post_password='' AND HEX(post_content)=HEX(%s)",
            $this->connection->posts,$new,current_time('mysql'),current_time('mysql',true),
            $post->ID,$post->post_type,$post->post_status,$post->post_content
        ));
        clean_post_cache($post->ID);
        return $changed===1;
    }


    // Copy serialized values inside the database, without executing option filters or
    // loading photos and restore journals into PHP. An existing destination always wins.
    public function copyOptions(?array $only=null): bool {
        $keys=$only===null?sb_legacy_options():array_intersect(sb_legacy_options(),$only);
        if($only===null)foreach(['sb_care_job_','sb_care_rows_','sb_care_log_','sb_restore_'] as $prefix){
            $found=$this->connection->get_col($this->connection->prepare("SELECT option_name FROM %i WHERE option_name LIKE %s",$this->connection->options,$this->connection->esc_like($prefix).'%'));
            if($this->connection->last_error||!is_array($found))return false;
            foreach($found as $name)if(preg_match('/^sb_(?:care_job_\d+|care_rows_\d+_[a-zA-Z0-9_]+|care_log_\d+_[a-zA-Z0-9]{24}|restore_(?:batch_[a-zA-Z0-9]{20}|[a-zA-Z0-9]{20}_\d+))$/D',$name))$keys[]=$name;
        }
        foreach(array_chunk(array_unique($keys),80) as $chunk){
            // Use the option name index first; the extra hex comparison rejects case-only
            // matches on case-insensitive databases. Never replace a live option.
            $inserted=$this->connection->query($this->connection->prepare(
                "INSERT INTO %i (option_name,option_value,autoload)
                 SELECT CONCAT('smartbeaver_',src.option_name),src.option_value,src.autoload
                 FROM %i src LEFT JOIN %i dest ON dest.option_name=CONCAT('smartbeaver_',src.option_name)
                 WHERE dest.option_id IS NULL AND src.option_name IN (".implode(',',array_fill(0,count($chunk),'%s')).")
                 AND HEX(src.option_name) IN (".implode(',',array_fill(0,count($chunk),'%s')).")
                 ORDER BY src.option_id",
                array_merge([$this->connection->options,$this->connection->options,$this->connection->options],$chunk,array_map(static fn($v)=>strtoupper(bin2hex($v)),$chunk))
            ));
            if($inserted===false||$this->connection->last_error)return false;
            $clear=array_map(static fn($v)=>'smartbeaver_'.$v,$chunk);
            wp_cache_delete_multiple(array_merge($clear,['alloptions','notoptions']),'options');
        }
        return true;
    }
    public function copyMetadata(bool $user=false): bool {
        $blog=get_current_blog_id();
        $table=$user?$this->connection->usermeta:$this->connection->postmeta;
        $column=$user?'user_id':'post_id';
        $idcol=$user?'umeta_id':'meta_id';
        $site=$this->connection->get_blog_prefix();
        if($user){
            $map=[
                '_'.$site.'sb_mcp_admin_access'=>'_'.$site.'smartbeaver_sb_mcp_admin_access',
                $site.'ps_wizard_advanced'=>$site.'smartbeaver_ps_wizard_advanced',
                $site.'ps_wizard_basic'=>$site.'smartbeaver_ps_wizard_basic',
            ];
            foreach(['sb_studio_view_','sb_lightbox_auto_','sb_health_history_'] as $prefix)$map[$prefix.$blog]='smartbeaver_'.$prefix.$blog;
        }else{
            $map=[];
            foreach(sb_legacy_meta() as $old)$map[$old]='_smartbeaver'.$old;
        }
        $present=$this->connection->get_col($this->connection->prepare(
            "SELECT DISTINCT meta_key FROM %i WHERE meta_key IN (".implode(',',array_fill(0,count($map),'%s')).") OR meta_key LIKE %s",
            array_merge([$table],array_keys($map),[$this->connection->esc_like('_sb_migration_').'%'])
        ));
        if($this->connection->last_error||!is_array($present))return false;
        foreach($present as $old){
            if(!$user&&preg_match('/^_sb_migration_[a-z0-9_-]+$/D',$old))$map[$old]='_smartbeaver'.$old;
            if(!isset($map[$old]))continue;
            $new=$map[$old];
            $cursor=0;
            do{
                // Bound by owner, not by row: repeated values for a single key must
                // be inserted together even when the owner is at a batch boundary.
                $owners=$this->connection->get_col($this->connection->prepare(
                    'SELECT DISTINCT %i FROM %i WHERE meta_key=%s AND %i>%d ORDER BY %i LIMIT 200',
                    $column,$table,$old,$column,$cursor,$column
                ));
                if($this->connection->last_error||!is_array($owners))return false;
                if(!$owners)break;
                $end=(int)end($owners);
                if($end<=$cursor)return false;
                $inserted=$this->connection->query($this->connection->prepare(
                    "INSERT INTO %i (%i,meta_key,meta_value)
                     SELECT src.%i,%s,src.meta_value FROM %i src
                     LEFT JOIN %i dest ON dest.%i=src.%i AND dest.meta_key=%s
                     WHERE src.meta_key=%s AND HEX(src.meta_key)=HEX(%s) AND src.%i>%d AND src.%i<=%d
                     AND dest.%i IS NULL ORDER BY src.%i",
                    $table,$column,$column,$new,$table,$table,$column,$column,$new,$old,$old,$column,$cursor,$column,$end,$idcol,$idcol
                ));
                if($inserted===false||$this->connection->last_error)return false;
                wp_cache_delete_multiple(array_map('intval',$owners),$user?'user_meta':'post_meta');
                $cursor=$end;
            }while(count($owners)===200);
        }
        return true;
    }

    public function journalKeys(string $prefix,?int $offset=null): array {
        if(!preg_match('/^smartbeaver_sb_restore_[a-zA-Z0-9]{20}_$/D',$prefix)&&$prefix!=='smartbeaver_sb_care_log_'.get_current_user_id().'_')throw new \RuntimeException('invalid');
        $key=md5(serialize([$this->connection->options,$prefix,$offset,wp_cache_get_last_changed('smartbeaver_journals')]));
        $keys=wp_cache_get($key,'smartbeaver_journals');
        if(is_array($keys))return $keys;
        if($offset===null){
            $keys=$this->connection->get_col($this->connection->prepare(
                'SELECT option_name FROM %i WHERE option_name LIKE %s ORDER BY option_id',
                $this->connection->options,$this->connection->esc_like($prefix).'%'
            ));
        }else{
            $keys=$this->connection->get_col($this->connection->prepare(
                'SELECT option_name FROM %i WHERE option_name LIKE %s ORDER BY option_id DESC LIMIT 50 OFFSET %d',
                $this->connection->options,$this->connection->esc_like($prefix).'%',max(0,(int)$offset)
            ));
        }
        if(!is_array($keys)||$this->connection->last_error)throw new \RuntimeException('read');
        if(count($keys)<=1000)wp_cache_set($key,$keys,'smartbeaver_journals',60);
        return $keys;
    }

    // Maintenance walks use an ID cursor and an upper bound to avoid shifting
    // pages while authors publish new material. Do not retain scan cursors.
    public function scanLimit(): int {
        $limit=$this->connection->get_var($this->connection->prepare(
            'SELECT COALESCE(MAX(ID),0) FROM %i',$this->connection->posts
        ));
        if($this->connection->last_error||!is_numeric($limit))throw new \RuntimeException('read');
        return (int)$limit;
    }

    // Keyset paging keeps the cost of the final page independent of its offset.
    public function cleanupStats(): array {
        $db=$this->connection;
        $stats=$db->get_row($db->prepare(
            "SELECT COUNT(*) AS total,COALESCE(MAX(ID),0) AS last_id FROM %i
             WHERE post_type='attachment' AND post_status='inherit' AND post_mime_type LIKE %s",$db->posts,'image/%'
        ));
        if($db->last_error||!$stats)throw new \RuntimeException('read');
        return [(int)$stats->total,(int)$stats->last_id];
    }

    public function cleanupImages(int $cursor,int $end,int $limit): array {
        if($cursor<0||$end<$cursor||$limit<1||$limit>250)throw new \RuntimeException('read');
        $db=$this->connection;
        $ids=$db->get_col($db->prepare(
            "SELECT ID FROM %i WHERE ID>%d AND ID<=%d AND post_type='attachment'
             AND post_status='inherit' AND post_mime_type LIKE %s ORDER BY ID LIMIT %d",
            $db->posts,$cursor,$end,'image/%',$limit
        ));
        if($db->last_error||!is_array($ids))throw new \RuntimeException('read');
        return array_map('intval',$ids);
    }

    // Match several files in one round trip. Only the owner's standard file
    // map and private maintenance records are exempt. Other owners count as use.
    public function cleanupLinks(array $files): array {
        $db=$this->connection;$blocked=[];
        foreach(array_chunk($files,24,true) as $group){
            $parts=[];$args=[];
            foreach($group as $i=>[$owner,$name]){
                if(!is_int($i)||$owner<1||!sb_media_filename($name))throw new \RuntimeException('invalid');
                foreach(array_unique([$name,rawurlencode($name)]) as $needle){
                    $parts[]='SELECT %d AS num, %d AS owner_id, %s AS pattern';
                    array_push($args,$i,$owner,'%'.$db->esc_like($needle).'%');
                }
            }
            $skip=[];
            foreach(['_transient_','_site_transient_','smartbeaver_sb_care_log_','smartbeaver_sb_care_rows_','smartbeaver_sb_cleanup_'] as $prefix)
                $skip[]=$db->esc_like($prefix).'%';
            $matches=$db->get_col($db->prepare(
                "SELECT DISTINCT n.num FROM (".implode(' UNION ALL ',$parts).") n WHERE
                 EXISTS (SELECT 1 FROM %i WHERE post_type<>'revision' AND (post_content LIKE n.pattern OR post_excerpt LIKE n.pattern))
                 OR EXISTS (SELECT 1 FROM %i WHERE (post_id<>n.owner_id OR meta_key NOT IN
                    ('_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes')) AND meta_value LIKE n.pattern)
                 OR EXISTS (SELECT 1 FROM %i WHERE option_name NOT LIKE %s AND option_name NOT LIKE %s
                    AND option_name NOT LIKE %s AND option_name NOT LIKE %s AND option_name NOT LIKE %s AND option_value LIKE n.pattern)
                 OR EXISTS (SELECT 1 FROM %i WHERE meta_value LIKE n.pattern)
                 OR EXISTS (SELECT 1 FROM %i WHERE meta_value LIKE n.pattern)
                 OR EXISTS (SELECT 1 FROM %i WHERE comment_content LIKE n.pattern)",
                array_merge($args,[$db->posts,$db->postmeta,$db->options],$skip,[$db->termmeta,$db->usermeta,$db->comments])
            ));
            if($db->last_error||!is_array($matches))throw new \RuntimeException('read');
            foreach($matches as $i)$blocked[(int)$i]=true;
        }
        return $blocked;
    }

    public function scanPosts(int $cursor,int $end,int $limit): array {
        if($cursor<0||$end<$cursor||$limit<1||$limit>500)throw new \RuntimeException('read');
        $ids=$this->connection->get_col($this->connection->prepare(
            "SELECT ID FROM %i WHERE ID>%d AND ID<=%d
             AND post_type NOT IN ('revision','customize_changeset','oembed_cache')
             AND post_status NOT IN ('auto-draft','trash') ORDER BY ID LIMIT %d",
            $this->connection->posts,$cursor,$end,$limit
        ));
        if($this->connection->last_error||!is_array($ids))throw new \RuntimeException('read');
        return array_map('intval',$ids);
    }

    public function conversionCandidates(int $after): ?array {
        if($after<0)return null;
        $ids=$this->connection->get_col($this->connection->prepare(
            "SELECT ID FROM %i WHERE post_type='attachment' AND post_mime_type IN ('image/jpeg','image/png')
             AND post_status='inherit' AND ID>%d ORDER BY ID LIMIT 51",
            $this->connection->posts,$after
        ));
        return $this->connection->last_error||!is_array($ids)?null:array_map('intval',$ids);
    }

    // One ownership query for disk discovery, cleanup and conversion. A failed
    // check must never look like an unreferenced file. Match exact paths later.
    public function mediaOwners(array $names,int $exclude=0,int $cursor=0,int $limit=100): array {
        if(!$names||count($names)>32||$exclude<0||$cursor<0||$limit<1||$limit>100)throw new \RuntimeException('ambiguous');
        $patterns=[];
        foreach($names as $name){
            if(!is_string($name)||$name===''||str_contains($name,"\0"))throw new \RuntimeException('ambiguous');
            $patterns[]='%'.$this->connection->esc_like($name).'%';
        }
        $ids=$this->connection->get_col($this->connection->prepare(
            "SELECT DISTINCT post_id FROM %i WHERE post_id<>%d AND post_id>%d
             AND meta_key IN ('_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes')
             AND (".implode(' OR ',array_fill(0,count($patterns),'meta_value LIKE %s')).")
             ORDER BY post_id LIMIT %d",
            array_merge([$this->connection->postmeta,$exclude,$cursor],$patterns,[$limit])
        ));
        if($this->connection->last_error||!is_array($ids))throw new \RuntimeException('ambiguous');
        return array_map('intval',$ids);
    }

    // Keep an empty-site check current even for statuses no longer registered.
    public function starterCandidates(): ?array {
        $rows=$this->connection->get_results($this->connection->prepare(
            "SELECT ID,post_type,post_status,post_title,post_name FROM %i
             WHERE post_type IN ('page','post') AND post_status NOT IN ('trash','auto-draft') LIMIT 4",
            $this->connection->posts
        ));
        return $this->connection->last_error||!is_array($rows)?null:$rows;
    }

    // Look up only the external folders in this preview. A failed read must
    // stop the import, not cause an existing series to be created again.
    public function importedSeries(string $origin,array $folders): array {
        if(!preg_match('/^_smartbeaver_sb_(?:filebird_folder|migration_[a-z0-9_-]+)$/D',$origin))throw new \RuntimeException('invalid');
        $map=[];
        foreach(array_chunk(wp_parse_id_list($folders),200) as $ids){
            $rows=$this->connection->get_results($this->connection->prepare(
                "SELECT p.ID,m.meta_value AS folder FROM %i p INNER JOIN %i m ON m.post_id=p.ID
                 WHERE p.post_type='post' AND m.meta_key=%s
                 AND m.meta_value IN (".implode(',',array_fill(0,count($ids),'%s')).")
                 ORDER BY p.post_date DESC,p.ID DESC,m.meta_id",
                array_merge([$this->connection->posts,$this->connection->postmeta,$origin],array_map('strval',$ids))
            ));
            if($this->connection->last_error||!is_array($rows))throw new \RuntimeException('read');
            foreach($rows as $item)$map[(int)$item->folder]=(int)$item->ID;
        }
        return $map;
    }


    public function hasUsage($term,int $id,bool $number,bool $font): bool {
        if($id<0||(!is_int($term)&&!is_string($term))||(string)$term==='')return true;
        $pattern=$number?'(^|[^0-9])'.intval($term).'([^0-9]|$)':'%'.$this->connection->esc_like((string)$term).'%';
        // One fresh statement checks every source of references at the same
        // instant. Never reuse a previous negative result before deleting a file.
        $used=$this->connection->get_var($this->connection->prepare(
            "SELECT CASE
            WHEN EXISTS (SELECT 1 FROM %i WHERE ID<>%d AND post_type<>'revision'
                AND (%d=0 OR post_type NOT IN ('wp_font_face','wp_font_family'))
                AND (CASE WHEN %d=1 THEN post_content REGEXP %s OR post_excerpt REGEXP %s
                         ELSE post_content LIKE %s OR post_excerpt LIKE %s END)) THEN 1
            WHEN EXISTS (SELECT 1 FROM %i WHERE post_id<>%d AND (%d=0 OR meta_key<>'_wp_font_face_file')
                AND meta_key NOT IN ('_edit_lock','_edit_last')
                AND (%d=0 OR meta_key NOT IN ('_wp_attachment_metadata','_wp_attachment_backup_sizes'))
                AND (CASE WHEN %d=1 THEN meta_value REGEXP %s ELSE meta_value LIKE %s END)) THEN 1
            WHEN EXISTS (SELECT 1 FROM %i WHERE option_name NOT LIKE %s AND option_name NOT LIKE %s
                AND option_name NOT IN ('smartbeaver_ps_local_faces','hs_local_faces')
                AND (CASE WHEN %d=1 THEN option_value REGEXP %s ELSE option_value LIKE %s END)) THEN 1
            WHEN EXISTS (SELECT 1 FROM %i WHERE (CASE WHEN %d=1 THEN meta_value REGEXP %s ELSE meta_value LIKE %s END)) THEN 1
            WHEN EXISTS (SELECT 1 FROM %i WHERE (CASE WHEN %d=1 THEN meta_value REGEXP %s ELSE meta_value LIKE %s END)) THEN 1
            ELSE 0 END",
            $this->connection->posts,$id,(int)$font,(int)$number,$pattern,$pattern,$pattern,$pattern,
            $this->connection->postmeta,$id,(int)$font,(int)$number,(int)$number,$pattern,$pattern,
            $this->connection->options,$this->connection->esc_like('_transient_').'%',$this->connection->esc_like('_site_transient_').'%',(int)$number,$pattern,$pattern,
            $this->connection->termmeta,(int)$number,$pattern,$pattern,
            $this->connection->usermeta,(int)$number,$pattern,$pattern
        ));
        return $this->connection->last_error!==''||(string)$used!=='0';
    }

    public function referencesFile(string $file,int $id): bool {
        $name=wp_basename($file);
        if($name===''||$id<0)return true;
        foreach(array_unique([$name,rawurlencode($name)]) as $needle){
            $like='%'.$this->connection->esc_like($needle).'%';
            $linked=$this->connection->get_var($this->connection->prepare(
                "SELECT EXISTS(SELECT 1 FROM %i WHERE post_type<>'revision' AND (post_content LIKE %s OR post_excerpt LIKE %s))
                  OR EXISTS(SELECT 1 FROM %i WHERE (post_id<>%d OR meta_key NOT IN ('_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes')) AND meta_value LIKE %s)",
                $this->connection->posts,$like,$like,$this->connection->postmeta,$id,$like
            ));
            if($this->connection->last_error!==''||(string)$linked!=='0')return true;
        }
        return false;
    }

    public function mediaPaths(array $paths,bool $includePublished): array {
        $paths=array_values(array_unique(array_filter($paths,'is_string')));
        sort($paths,SORT_STRING);
        $out=[];
        foreach(array_chunk($paths,250) as $chunk){
            $key='paths-'.md5(serialize([$this->connection->posts,wp_cache_get_last_changed('posts'),$includePublished,$chunk]));
            $rows=wp_cache_get($key,'smartbeaver');
            if(!is_array($rows)){
                $rows=$this->connection->get_results($this->connection->prepare(
                    "SELECT m.post_id,m.meta_value FROM %i m INNER JOIN %i p ON p.ID=m.post_id
                    WHERE m.meta_key='_wp_attached_file' AND p.post_type='attachment'
                    AND p.post_status IN ('inherit',%s) AND m.meta_value IN (".implode(',',array_fill(0,count($chunk),'%s')).")",
                    array_merge([$this->connection->postmeta,$this->connection->posts,$includePublished?'publish':'inherit'],$chunk)
                ),ARRAY_A);
                if($this->connection->last_error||!is_array($rows))return [];
                if(count($rows)<=500)wp_cache_set($key,$rows,'smartbeaver',300);
            }
            foreach($rows as $row)$out[]=$row;
        }
        return $out;
    }

    public function healthCounts(): array {
        $key='health-database-'.get_current_blog_id();
        $counts=wp_cache_get($key,'smartbeaver');
        if(is_array($counts))return $counts;
        $counts=$this->connection->get_row($this->connection->prepare(
            "SELECT (SELECT COUNT(*) FROM %i m LEFT JOIN %i p ON p.ID=m.post_id WHERE p.ID IS NULL) AS orphan_count,
                    (SELECT COUNT(*) FROM %i WHERE option_name LIKE %s AND CAST(option_value AS SIGNED) BETWEEN 1 AND %d) AS expired_count",
            $this->connection->postmeta,$this->connection->posts,$this->connection->options,$this->connection->esc_like('_transient_timeout_').'%',time()
        ),ARRAY_A);
        if(!$counts||$this->connection->last_error)return ['orphanMeta'=>0,'expired'=>0];
        $result=['orphanMeta'=>(int)$counts['orphan_count'],'expired'=>(int)$counts['expired_count']];
        wp_cache_set($key,$result,'smartbeaver',60);
        return $result;
    }

    public function fileBirdFolders(): array {
        $table=$this->connection->prefix.'fbv';
        if(!preg_match('/^[a-zA-Z0-9_]+$/D',$table))return [];
        $relations=$table.'_attachment_folder';
        $tables=$this->connection->get_col($this->connection->prepare('SHOW TABLES LIKE %s',$this->connection->esc_like($table).'%'));
        if($this->connection->last_error||!is_array($tables)||!in_array($table,$tables,true)||!in_array($relations,$tables,true))return [];
        // FileBird installations differ in optional columns. Check the live schema
        // before applying user visibility; do not cache a permission across imports.
        foreach([$table,$relations] as $sourceTable){
            $columns=$this->connection->get_col($this->connection->prepare('SHOW COLUMNS FROM %i',$sourceTable));
            if($this->connection->last_error||!$columns)return [];
            if($sourceTable===$table)$fields=$columns;
            else $links=$columns;
        }
        if(array_diff(['id','name','parent'],$fields)||array_diff(['folder_id','attachment_id'],$links))return [];
        $types=in_array('post_type',$fields,true);
        $owner=in_array('created_by',$fields,true);
        // An always-true first operand disables a missing restriction for older schemas.
        // The fallback identifier must still exist for the database to parse the query.
        $pairs=$this->connection->get_results($this->connection->prepare(
            "SELECT f.id,f.name,f.parent,r.attachment_id
             FROM %i f LEFT JOIN %i r ON r.folder_id=f.id
             WHERE (%d=0 OR f.%i='attachment') AND (%d=0 OR f.%i IN (0,%d))
             ORDER BY f.id,r.attachment_id",
            $table,$relations,(int)$types,$types?'post_type':'name',(int)$owner,$owner?'created_by':'id',get_current_user_id()
        ));
        if($this->connection->last_error||!is_array($pairs))return [];
        $rows=[];
        foreach($pairs as $pair){
            $id=(int)$pair->id;
            if(!isset($rows[$id])){
                $name=sanitize_text_field(html_entity_decode($pair->name,ENT_QUOTES|ENT_HTML5,'UTF-8'));
                if($id<1||$name==='')continue;
                $rows[$id]=['name'=>$name,'parent'=>(int)$pair->parent,'ids'=>[]];
            }
            $photo=(int)$pair->attachment_id;
            if($photo>0)$rows[$id]['ids'][$photo]=$photo;
        }
        return $rows;
    }

    public function foldersByTaxonomy(string $taxonomy): array {
        if($taxonomy===''||strlen($taxonomy)>32)return [];
        // Keep virtual folders accessible even after the source plugin was deactivated.
        $key='taxonomy-'.md5(serialize([$this->connection->posts,$taxonomy,wp_cache_get_last_changed('terms'),wp_cache_get_last_changed('posts')]));
        $cached=wp_cache_get($key,'smartbeaver');
        if(is_array($cached))return $cached;
        $entries=$this->connection->get_results($this->connection->prepare(
            "SELECT t.term_id,t.name,tt.parent,p.ID AS media_id
             FROM %i t INNER JOIN %i tt ON tt.term_id=t.term_id
             LEFT JOIN %i r ON r.term_taxonomy_id=tt.term_taxonomy_id
             LEFT JOIN %i p ON p.ID=r.object_id AND p.post_type='attachment'
             WHERE tt.taxonomy=%s ORDER BY t.term_id,r.object_id",
            $this->connection->terms,$this->connection->term_taxonomy,$this->connection->term_relationships,$this->connection->posts,$taxonomy
        ));
        if($this->connection->last_error||!is_array($entries))return [];
        $rows=[];
        foreach($entries as $entry){
            $id=(int)$entry->term_id;
            if(!isset($rows[$id])){
                $name=sanitize_text_field(html_entity_decode($entry->name,ENT_QUOTES|ENT_HTML5,'UTF-8'));
                if($id<1||$name==='')continue;
                $rows[$id]=['name'=>$name,'parent'=>(int)$entry->parent,'ids'=>[]];
            }
            $media=(int)$entry->media_id;
            if($media>0)$rows[$id]['ids'][$media]=$media;
        }
        if(count($entries)<3000)wp_cache_set($key,$rows,'smartbeaver',120);
        return $rows;
    }

    public function dependencyPage(int $after): array {
        $key='fb-scan-'.get_current_blog_id().'-'.wp_cache_get_last_changed('posts').'-'.$after;
        $cached=wp_cache_get($key,'smartbeaver');
        if(is_array($cached))return $cached;
        $ids = $this->connection->get_col($this->connection->prepare(
            "SELECT p.ID FROM %i p WHERE p.ID > %d AND p.post_type <> 'revision'
            AND p.post_status NOT IN ('trash','auto-draft') AND
            (LOWER(p.post_content) LIKE %s OR LOWER(p.post_content) LIKE %s OR EXISTS
            (SELECT 1 FROM %i m WHERE m.post_id=p.ID AND m.meta_key=%s))
            ORDER BY p.ID LIMIT 40", $this->connection->posts,$after,'%filebird%','%fbv%',$this->connection->postmeta,SB_FB_BACKUP));
        sb_fb_require(!$this->connection->last_error && is_array($ids), 'Datenbankprüfung unvollständig.', 'Database check incomplete.');
        $page=['ids'=>array_map('intval',$ids),'more'=>count($ids)===40];
        wp_cache_set($key,$page,'smartbeaver',60);
        return $page;
    }

    public function hasBuilderReferences(): bool {
        $key='fb-meta-'.get_current_blog_id().'-'.wp_cache_get_last_changed('posts');
        $cached=wp_cache_get($key,'smartbeaver');
        if(is_int($cached))return (bool)$cached;
        $data = $this->connection->get_var($this->connection->prepare(
            "SELECT m.post_id FROM %i m INNER JOIN %i p ON p.ID=m.post_id
             WHERE p.post_type <> 'revision' AND p.post_status NOT IN ('trash','auto-draft')
             AND m.meta_key NOT IN (%s,'_smartbeaver_sb_gallery_previous','_edit_lock','_edit_last')
             AND (LOWER(m.meta_value) LIKE %s OR LOWER(m.meta_value) LIKE %s OR LOWER(m.meta_value) LIKE %s) LIMIT 1",
            $this->connection->postmeta,$this->connection->posts,SB_FB_BACKUP,'%filebird/%','%[filebird%','%[fbv%'));
        sb_fb_require(!$this->connection->last_error,'Zusatzfelder konnten nicht geprüft werden.', 'Could not check custom fields.');
        wp_cache_set($key,(int)(bool)$data,'smartbeaver',60);
        return (bool)$data;
    }

    public function folderMemberships(array $folders): array {
        $table = $this->connection->prefix.'fbv';
        sb_fb_require($folders && count($folders) <= 100 && preg_match('/^[a-zA-Z0-9_]+$/D', $table),
            'Ordnerauswahl prüfen.', 'Review folder selection.');
        $numbers = [];
        foreach ($folders as $folder) {
            sb_fb_require((is_int($folder) || is_string($folder)) && (int)$folder > 0 && (string)(int)$folder === (string)$folder,
                'Ungültige Ordner-ID.', 'Invalid folder ID.');
            $numbers[(int)$folder] = (int)$folder;
        }
        $links = $table.'_attachment_folder';
        $rows = $this->connection->get_results($this->connection->prepare(
            "SELECT f.id, a.attachment_id FROM %i f LEFT JOIN %i a ON a.folder_id=f.id
             WHERE f.id IN (".implode(',',array_fill(0,count($numbers),'%d')).") AND f.created_by IN (0,%d) LIMIT 1001", array_merge([$table,$links],array_values($numbers),[get_current_user_id()])));
        sb_fb_require(!$this->connection->last_error && $rows && count($rows) <= 1000,
            'Ordnerzugriff und Größe prüfen (max. 1.000 Zuordnungen).', 'Check folder access and size (up to 1,000 assignments).');
        return [$numbers,$rows];
    }

    public function publicGalleryBatch(int $cursor,array $assigned): array {
        $ids=array_values(array_unique(array_map('absint',$assigned)))?:[0];
        $rows=$this->connection->get_col($this->connection->prepare("SELECT ID FROM %i WHERE ID>%d AND post_status='publish'
            AND post_password='' AND post_type NOT IN ('attachment','revision')
            AND (post_content LIKE %s OR post_content LIKE %s OR ID IN (".implode(',',array_fill(0,count($ids),'%d')).")) ORDER BY ID LIMIT 21",
            array_merge([$this->connection->posts,$cursor,'%sb-folder-gallery%','%wp:smartbeaver/%'],$ids)));
        if($this->connection->last_error||!is_array($rows))throw new \RuntimeException('read');
        return array_map('intval',$rows);
    }
}
