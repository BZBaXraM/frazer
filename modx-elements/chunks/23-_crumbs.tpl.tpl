{'Localizator' | snippet : [
'snippet' => 'pdoCrumbs',
'showHome' => 1,
'showCurrent' => 1,
'outputSeparator' => ' / ',
'tplWrapper' => '@INLINE <ul class="breadcrumbs">{$output}</ul>',
'tpl' => '@INLINE <li><a href="{$link}">{$pagetitle}</a></li>',
'tplCurrent' => '@INLINE <li class="active">{$pagetitle}</li>'
]}