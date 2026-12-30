<?php
include "connection.php";
require_login();
include "lib/ui.php";
// National helplines of India.
$numbers = [
    ['112', 'All emergencies', 'Police, fire and ambulance', 'siren'],
    ['101', 'Fire', 'Fire brigade', 'flag'],
    ['108', 'Ambulance', 'Medical emergency', 'heart'],
    ['1906', 'Gas leak', 'LPG leak helpline', 'siren'],
    ['1912', 'Electricity', 'Power supply complaints', 'electrical'],
    ['1091', 'Women helpline', 'Police help for women', 'shield'],
    ['1098', 'Child helpline', 'Help for children', 'users'],
    ['1930', 'Cyber fraud', 'Report online money fraud', 'lock'],
];
$steps = [
    'Gas smell' => ['Do not touch any switch or light a flame.', 'Close the cylinder valve and open the windows.', 'Go outside, then call 1906.'],
    'Water flooding' => ['Close the main valve of your home.', 'Switch off power at the main board only if the floor there is dry.', 'Tell the home below, then raise a plumbing concern.'],
    'Electric shock or sparks' => ['Do not touch the person or the wire with bare hands.', 'Switch off the main supply.', 'Call 112 if anyone is hurt.'],
    'Someone stuck in the lift' => ['Press the alarm and keep talking to them.', 'Do not force the doors.', 'Call the lift company, or 112 if anyone feels unwell.'],
];
page_start(t('Emergency'), 'help.php');
?>
<div class="page-title"><h1><?php echo te('Emergency'); ?></h1><p class="muted"><?php echo te('Tap a number to call. Samadhaan does not call for you.'); ?></p></div>
<div class="numbers">
    <?php foreach ($numbers as $n) { ?>
    <a class="card number glow" href="tel:<?php echo $n[0]; ?>"><span class="cat-ico"><?php echo icon($n[3]); ?></span><span><b><?php echo $n[0]; ?></b><strong><?php echo te($n[1]); ?></strong><small class="muted"><?php echo te($n[2]); ?></small></span></a>
    <?php } ?>
</div>
<section><h2><?php echo te('What to do first'); ?></h2>
    <div class="grid grid-2"><?php foreach ($steps as $title => $list) { ?>
        <div class="card"><h3><?php echo te($title); ?></h3><ol class="todo"><?php foreach ($list as $s) { ?><li><?php echo te($s); ?></li><?php } ?></ol></div>
    <?php } ?></div>
</section>
<?php page_end();
