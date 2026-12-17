<?php
session_start();
session_destroy();
header("Location: vista_admin.php");
exit;