<?php
declare(strict_types=1);
function replace_metadata(string $html,string $title,string $description): string {
    $title=trim($title);$description=trim($description);
    if ($title==='' || $description==='' || mb_strlen($title)>160 || mb_strlen($description)>320) throw new RuntimeException('Enter a title up to 160 characters and a description up to 320 characters.');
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
    return $html;
}
