<?php
// Stub do arquivo real do WordPress: só o dbDelta é usado.
function dbDelta( $sql ) {
	$GLOBALS['__dbcreate'] = $sql;
	return array();
}
