<?php 

	require_once("GDB.php");
	date_default_timezone_set('Europe/Berlin');
	header('Content-Type: text/plain; charset=utf-8'); 
	
	$db = new GDB();

echo "in\n";
$handle = fopen("/usr/local/razmena_core/eksport_akviz_izmene.txt", "r");
if ($handle) {
    while (($line = fgets($handle)) !== false) {
        // process the line read.
		// 4904793832~764~{"status":"neakv","id":"4904793832","linija":"a","mbr":"1803961880059","mst_id":"RUMA", "adresa":"PETRA KO¦I¦A 85","naziv":"STANI¦ MIJOMIR","kontakt_osnovni":"0616867700","detalji":"","operacije":"AKVIZICIJA,ANALIZA","dat_posl_koresp":"","dat_posl_followup":""}
echo "LINE: " . $line . "\n";
		$e = explode("~", $line);
		$id = $e[0];
		$mst_id = $e[1];
		$data_txt = rtrim(iconv( "Windows-1250", "UTF-8", ($e[2])), "\n");
		$data = json_decode($data_txt, true);
		if(!is_null($data)) {
			$query = "INSERT INTO tbl_client_skraceno(_id, client_id, mesto_id, data) VALUES (NULL, " . $id . "," . $mst_id . ",'" . $data_txt . 
				"') ON DUPLICATE KEY UPDATE data='" . $data_txt . "';";
			$db->execute($query);
		} 
		else {
			echo "ERROR JSON: " . $id . " - " . $line . "\n";
		}	
    }
    fclose($handle);
} else {
    // error opening the file.
    echo "error opening the file.\n";
} 
echo "finished akviz\n";

	$db->close();

?>