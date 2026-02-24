<?php
$url = "https://soundcloud.com/johan-194008712/686b16d9f3ea0-1";
// Trying various hide parameters: show_artwork=false, hide_related=true, show_comments=false, show_user=false, show_reposts=false, show_teaser=false, visual=false, sharing=false, like=false, purchase=false, download=false
echo '<iframe width="100%" height="166" scrolling="no" frameborder="no" allow="autoplay" src="https://w.soundcloud.com/player/?url=' . urlencode($url) . '&color=%232563eb&auto_play=false&hide_related=true&show_comments=false&show_user=false&show_reposts=false&show_teaser=false&sharing=false&like=false&show_playcount=false"></iframe>';
?>
