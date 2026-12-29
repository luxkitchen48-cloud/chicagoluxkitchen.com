<?php
declare(strict_types=1);
function editable_pattern(): string {
 return '~<(?:script|style)\\b[^>]*>.*?</(?:script|style)\\s*>(*SKIP)(*F)|(<(h[1-3]|p|span|a|button)\\b[^>]*>)([^<]{1,3000})(</\\2\\s*>)~is';
}
function editable_match(array $m): bool {
 return trim(html_entity_decode($m[3],ENT_QUOTES|ENT_HTML5,'UTF-8'))!=='' && !preg_match('~material-symbols|aria-hidden\\s*=\\s*["\x27]true["\x27]~i',$m[1]);
}
function editable_blocks(string $html): array {
 preg_match_all(editable_pattern(),$html,$matches,PREG_SET_ORDER);$out=[];
 foreach($matches as $m) if(editable_match($m)) $out[]=html_entity_decode(trim($m[3]),ENT_QUOTES|ENT_HTML5,'UTF-8');
 return $out;
}
function apply_editable_blocks(string $html,array $values): string {
 $index=0;
 $updated=preg_replace_callback(editable_pattern(),function($m)use(&$index,$values){
  if(!editable_match($m))return $m[0];
  $value=$values[$index]??null;$index++;
  if(!is_string($value)||mb_strlen($value)>3000||trim($value)==='')throw new RuntimeException('Each text field must contain between 1 and 3,000 characters.');
  $current=html_entity_decode(trim($m[3]),ENT_QUOTES|ENT_HTML5,'UTF-8');
  if($value===$current)return $m[0];
  preg_match('/^(\\s*)(.*?)(\\s*)$/s',$m[3],$space);
  return $m[1].($space[1]??'').htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').($space[3]??'').$m[4];
 },$html);
 if(!is_string($updated)||$index!==count($values))throw new RuntimeException('Page fields changed. Reload and try again.');
 return $updated;
}
