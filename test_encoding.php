<?php

use App\Models\SignatoryMayor;

$m = SignatoryMayor::first();
echo 'FName is valid UTF-8? '.(mb_check_encoding($m->FName, 'UTF-8') ? 'yes' : 'no')."\n";
echo 'Position is valid UTF-8? '.(mb_check_encoding($m->Position, 'UTF-8') ? 'yes' : 'no')."\n";
echo 'Signature is valid UTF-8? '.(mb_check_encoding($m->Signature, 'UTF-8') ? 'yes' : 'no')."\n";
