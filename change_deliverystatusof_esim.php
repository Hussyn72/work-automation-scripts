<?
date_default_timezone_set("Asia/Kolkata");
$log_file = '/tmp/change_deliverystatusof_esim.log';
file_put_contents($log_file, date("Y-m-d H:i:s") . '->'.'***********Begin************'. PHP_EOL, FILE_APPEND);

//DB CONNECTION
global $DBConn;
$DBConn = pg_connect("dbname='e2fax' user='domains'");

if(!$DBConn)
{
	echo "Error : Unable to open database\n";
	file_put_contents($log_file, date("Y-m-d H:i:s") . ' Error : Unable to open database'.  PHP_EOL, FILE_APPEND);
}
else
{
	//  echo "Opened database successfully\n";
	file_put_contents($log_file, date("Y-m-d H:i:s") . ' DB Connection Established'.  PHP_EOL, FILE_APPEND);
}


//Getting the list of order number to be updated.
$today = date("Y-m-d")." 23:59:59";
$yesterday = date("Y-m-d", strtotime("-1 day")) . " 00:00:00";
file_put_contents($log_file, date("Y-m-d H:i:s") . 'Today ->' .$today. 'Yesterday -> '.$yesterday.  PHP_EOL, FILE_APPEND); 
$Query = "select tripid,order_no,status,update_date from clienttrip where activated = true and update_date between '$yesterday' and '$today' and order_no is not null and tripid ilike '%esim%' and order_no not like '%-%'";
file_put_contents($log_file, date("Y-m-d H:i:s") . 'Query for getting order number records ->' .$Query.PHP_EOL, FILE_APPEND);
$ExecuteQuery = pg_query($DBConn,$Query);
if($ExecuteQuery){

	$getrows = pg_fetch_all($ExecuteQuery);
	if($getrows){
		foreach($getrows as $row){

			$order_id = $row['order_no'];



			if ($order_id > 0) {

				//$order_id =  $argv[1];
				//$order_id = "364512";
				//$order_id = $_POST['order_id'];

				file_put_contents($log_file, date("Y-m-d H:i:s") . ' order number is ' . $order_id . PHP_EOL, FILE_APPEND);
				$username = 'ck_8efb60984738bd6b53581a483439a2e4f52c102e'; // Add your own Consumer Key here
				$password = 'cs_91b8c2ad305565c5feaaf5c1296164ed4eb4e534'; // Add your own Consumer Secret here
				//get the order status now
				$t=time();
				$url='https://www.tsim.in/wc-api/v3/orders/' . $order_id. '/?consumer_key='.$username.'&consumer_secret='.$password.'&t='.$t;
				file_put_contents($log_file, date("Y-m-d H:i:s") . 'URL ->'.$url . PHP_EOL, FILE_APPEND);
				$curlreq = curl_init($url);
				curl_setopt($curlreq, CURLOPT_TIMEOUT, 5);
				curl_setopt($curlreq, CURLOPT_CONNECTTIMEOUT, 5);
				curl_setopt($curlreq, CURLOPT_RETURNTRANSFER, true);
				$data = curl_exec($curlreq);
				curl_close($curlreq);
				//file_put_contents($log_file, date("Y-m-d H:i:s") . ' data is ' . $data . PHP_EOL, FILE_APPEND);
				$decoded_data = json_decode($data,true);
				$curr_status=$decoded_data["order"]["status"];
				file_put_contents($log_file, date("Y-m-d H:i:s") . ' current order status is ' . $curr_status . PHP_EOL, FILE_APPEND);

				if ($curr_status <> "processing" &&  $curr_status <> "payment_recd" &&  $curr_status <> "delivery"){
					file_put_contents($log_file, date("Y-m-d H:i:s") . ' current order status is not processing, so not updating ' . PHP_EOL, FILE_APPEND);
					unset($curr_status);
				}
				else{

					$Query = "/*NO LOAD BALANCE*/select * from clienttrip where order_no='$order_id'";
					file_put_contents($log_file, date("Y-m-d H:i:s") . 'Order activation check query ->'.$Query . PHP_EOL, FILE_APPEND);
					$ExecQuery = pg_query($DBConn, $Query);

					if ($ExecQuery) {
						$allTrue = true;
						$rowsCount = pg_num_rows($ExecQuery);
						file_put_contents($log_file, date("Y-m-d H:i:s") . "Fetched record Rows -> " . $rowsCount . PHP_EOL, FILE_APPEND);
						$rows = pg_fetch_all($ExecQuery);

						foreach($rows as $row) {

							//file_put_contents($log_file, date("Y-m-d H:i:s") . "Fetched record -> " . json_encode($row) . PHP_EOL, FILE_APPEND);
							file_put_contents($log_file, date("Y-m-d H:i:s") . "Activated  -> " . $row['activated'] . PHP_EOL, FILE_APPEND);

							if ($row['activated'] !== 't') {
								$allTrue = false;
								break;
							}
						}

						if ($row > 0) {
							if ($allTrue) {
								file_put_contents($log_file, date("Y-m-d H:i:s") . "All records have activated as true. Proceeding to update WooCommerce." . PHP_EOL, FILE_APPEND);

								file_put_contents($log_file, date("Y-m-d H:i:s") . ' current order status is processing/payment_recd/delivery, so updating to completed' . PHP_EOL, FILE_APPEND);
								$data='{"status":"completed"}';
								$url2 = 'https://www.tsim.in/wp-json/wc/v3/orders/' . $order_id. '/?consumer_key='.$username.'&consumer_secret='.$password;
								file_put_contents($log_file, date("Y-m-d H:i:s") . '->'.'URL set to ' . $url2 .' data - '.$data. PHP_EOL, FILE_APPEND);
								$ch = curl_init($url2);
								curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
								curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
								curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
								curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
								curl_setopt($ch, CURLOPT_HTTPHEADER, array(
									'Content-Type: application/json',
									'Content-Length: ' . strlen($data))
								);
								$result = curl_exec($ch);
								curl_close($ch);
								$res = json_decode($result,true);
								$ret_status=$res["status"];
								file_put_contents($log_file, date("Y-m-d H:i:s") . ' current order status json is ' . $result . PHP_EOL, FILE_APPEND);
								file_put_contents($log_file, date("Y-m-d H:i:s") . '->'.'Status set to ' . $ret_status . PHP_EOL, FILE_APPEND);
								if ($ret_status == "completed"){
									file_put_contents($log_file, date("Y-m-d H:i:s") . '->'.'Success' . PHP_EOL, FILE_APPEND);
									echo json_encode(['code' => 200,'msg' => 'status Updated Sucessfully to Complete']);

									$updateQuery = "update clienttrip set status='Delivered' where order_no='$order_id'";
									file_put_contents($log_file, date("Y-m-d H:i:s") . "Update Query ->".$updateQuery . PHP_EOL, FILE_APPEND);
									$ExecuteUpdateQuery = pg_query($DBConn,$updateQuery);
									if($ExecuteUpdateQuery)
										file_put_contents($log_file, date("Y-m-d H:i:s") . '->'.'clienttrip status update Sucessful' . PHP_EOL, FILE_APPEND);
									else
										file_put_contents($log_file, date("Y-m-d H:i:s") . '->'.'clienttrip status update Failed' . PHP_EOL, FILE_APPEND);

								}
								else{
									file_put_contents($log_file, date("Y-m-d H:i:s") . '->'.'Failed' . PHP_EOL, FILE_APPEND);
									echo json_encode(['code' => 400,'msg' => 'status Updateding Failed.']);
								}

							} else {
								file_put_contents($log_file, date("Y-m-d H:i:s") . "At least one record of eSIM has activated as false." . PHP_EOL, FILE_APPEND);
							}
						} else {
							file_put_contents($log_file, date("Y-m-d H:i:s") . "No records found for order ID: $order_id" . PHP_EOL, FILE_APPEND);
						}
					} else {
						file_put_contents($log_file, date("Y-m-d H:i:s") . "Failed to execute query." . PHP_EOL, FILE_APPEND);
					}

					unset($curr_status,$allTrue);
				}

			} else {
				file_put_contents($log_file, date("Y-m-d H:i:s") . "Order number not Found.\n".PHP_EOL, FILE_APPEND);
			}
		}//foreach loop
	}else{
		file_put_contents($log_file, date("Y-m-d H:i:s") . "Failed to getting Order Numbers.\n".PHP_EOL, FILE_APPEND);
	}


}else{                  
	file_put_contents($log_file, date("Y-m-d H:i:s") . "Query Failed for getting Order Numbers.\n".PHP_EOL, FILE_APPEND);
}

?>
