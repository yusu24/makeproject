<?php
foreach(glob('database/migrations/*retail_tables*') as $f) {
    echo $f . "\n";
}
