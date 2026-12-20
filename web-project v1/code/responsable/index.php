<?php
require_once __DIR__ . "/../includes/init.php";
redirect(club_responsable() ? "responsable/evenements.php" : "index.php");
