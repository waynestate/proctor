<?php

// fixture: stands in for Squire's deploy-time Oracle probe, unchanged since Squire wrote it.
$connection = @oci_connect('probe', 'not-a-password', '//db.example.invalid/XE');
$statement = oci_parse($connection, 'SELECT global_name FROM global_name');
