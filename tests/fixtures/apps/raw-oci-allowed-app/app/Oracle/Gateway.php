<?php

namespace Fixture\Oracle;

/**
 * The app's one Oracle layer: every read goes through here with binds.
 */
class Gateway
{
    public function connect()
    {
        // proctor-ignore raw-oci: the app's one Oracle layer; values reach Oracle only as binds
        return oci_connect('app_ro', 'not-a-password', '//db.example.invalid/XE');
    }

    public function prepare($conn, string $sql)
    {
        return oci_parse($conn, $sql); /* proctor-ignore raw-oci: same layer, statement prepared for binds */
    }

    public function stray()
    {
        // proctor-ignore raw-oci:
        $bare = oci_connect('app_ro', 'not-a-password', '//db.example.invalid/XE');
        // proctor-ignore raw-oci: two lines up is too far

        $far = ocilogon('app_ro', 'not-a-password', '//db.example.invalid/XE');
        // proctor-ignore oracle-sql-interpolation: names another check
        $other = oci_parse($bare, 'SELECT 1 FROM DUAL');

        return [$bare, $far, $other];
    }
}
