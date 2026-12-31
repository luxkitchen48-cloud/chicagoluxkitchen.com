<?php
declare(strict_types=1);
function replace_metadata(string $html,string $title,string $description): string {
    $title=trim($title);$description=trim($description);
    if ($title==='' || $description==='' || mb_strlen($title)>160 || mb_strlen($description)>320) throw new RuntimeException('Enter a title up to 160 characters and a description up to 320 characters.');
    $rawTitle=$title; $rawDescription=$description;
    $title=htmlspecialchars($title,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $description=htmlspecialchars($description,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $html=preg_replace_callback('~(<title\\b[^>]*>)(.*?)(</title\\s*>)~is',fn($m)=>$m[1].$title.$m[3],$html,-1,$titleCount);
    if (!is_string($html) || $titleCount!==1) throw new RuntimeException('The page must have exactly one title.');
    $html=preg_replace_callback('~<meta\\b(?=[^>]*\\bname=["\x27]description["\x27])[^>]*>~i',function($m)use($description){
        $tag=preg_replace_callback('~(\\bcontent=)(["\x27])[^"\x27]*\\2~i',fn($a)=>$a[1].$a[2].$description.$a[2],$m[0],-1,$count);
        if (!$count) throw new RuntimeException('The description tag cannot be edited safely.');
        return $tag;
    },$html,-1,$descriptionCount);
    if (!is_string($html) || $descriptionCount!==1) throw new RuntimeException('The page must have exactly one description.');
    // Keep share-card metadata synchronized when the editable search fields change.
    $html=preg_replace_callback('~<meta\\b(?=[^>]*\\b(?:property|name)=["\\x27](og:title|twitter:title|og:description|twitter:description)["\\x27])[^>]*>~i',function($m)use($title,$description){
        $value=str_ends_with(strtolower($m[1]),':title')?$title:$description;
        return preg_replace_callback('~(\\bcontent=)(["\\x27])[^"\\x27]*\\2~i',fn($a)=>$a[1].$a[2].$value.$a[2],$m[0],1);
    },$html);
    if (!is_string($html)) throw new RuntimeException('The share metadata could not be updated.');
    // Update only the page-specific schema, not the business entity or service facts.
    $html=preg_replace_callback('~(<script\\b[^>]*type=["\\x27]application/ld\\+json["\\x27][^>]*>)(.*?)(</script\\s*>)~is',function($m)use($rawTitle,$rawDescription){
        $data=json_decode(trim($m[2]),true);
        if (!is_array($data) || !isset($data['@graph']) || !is_array($data['@graph'])) return $m[0];
        $changed=false;
        foreach ($data['@graph'] as &$node) {
            if (is_array($node) && isset($node['@id']) && is_string($node['@id']) && str_ends_with($node['@id'],'#webpage')) {
                $node['name']=$rawTitle; $node['description']=$rawDescription; $changed=true;
            }
        }
        unset($node);
        if (!$changed) return $m[0];
        $json=json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_THROW_ON_ERROR);
        return $m[1]."\n".$json."\n".$m[3];
    },$html);
    if (!is_string($html)) throw new RuntimeException('The structured page details could not be updated.');
    return $html;
}
