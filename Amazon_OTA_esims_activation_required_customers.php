<?
date_default_timezone_set("Asia/Calcutta");

//require('fpdf.php');

require_once('/home/staff/omv3/ownmail/scripts/tcpdf/tcpdf.php');

function logMessage($message, $details = null) {
    $log_file = '/tmp/Amazon_OTA_esims_activation_required_customers.log';
    $ip_address = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'CLI';
    $log_message = date("Y-m-d H:i:s") . " [PID: " . getmypid() . ", IP: " . $ip_address . "] " . $message . PHP_EOL;
    
    if ($details !== null) {
        foreach ($details as $key => $value) {
            $log_message .= date("Y-m-d H:i:s") . " $key: $value\n";
        }
    }
    
    file_put_contents($log_file, $log_message, FILE_APPEND);
}




$DBConn = pg_connect("dbname='e2fax' user='domains'");

if (!$DBConn){
	echo "Error : Unable to open database\n";
	logMessage("Error : Unable to open database");

}
else{
	logMessage("Database Connection Established");
}

logMessage("*************************** START ******************* * * * * *");

// Get today's date till 23:59:59
$todayEnd = date('Y-m-d 23:59:59');

// Get the date 10 days ago from today
$past10Days = date('Y-m-d 00:00:00', strtotime('-10 days'));

$Query = "select * from amazon_order_items_view where sellersku ~* 'mob|tmo|att|unlimited-usa-sim-card-t|unlimited-usa-sim-t|unlimited-usa-can-mex-sim' and sellersku !~* 'lyca' and  sellersku ~ 'esim' and amazonorderid in (select order_no from clienttrip_flags where email_instruction_sent=false) and orderstatus not in ('Canceled','Pending')";
logMessage("Query For getting records => ".$Query);
$ExecuteQuery = pg_query($DBConn,$Query);
if($ExecuteQuery)
{
	$rows = pg_fetch_all($ExecuteQuery);
	if($rows <= 0)
	{
		logMessage("Zero Records Found");
	}
	else
	{

	foreach($rows as $row)
	{
		$BuyerEmail = $row['buyeremail'];
                $Purchase_date = $row['purchase_date'];
                $MarketplaceID = $row['marketplaceid'];
                $Saleschannel = $row['saleschannel'];
                $Orderstatus = $row['orderstatus'];
                $title = $row['title'];
                $country = $row['country'];
		$order_id = $row['amazonorderid'];

		logMessage("START OF NEW ITERATION----------------------------------------------");

		logMessage("Buyer Email => ".$BuyerEmail);	
		logMessage("Purchase Date => ".$Purchase_date);
		logMessage("MarketplaceID =>".$MarketplaceID);
		logMessage("Saleschannel => ".$Saleschannel);
		logMessage("Orderstatus => ".$Orderstatus);
		logMessage("title => ".$title);
		logMessage("country => ".$country);
		logMessage("order_id => ".$order_id);

		if($BuyerEmail == NULL || $Saleschannel == NULL || $title == NULL)
		{
			logMessage("Buyer Email OR TITLE OR Sales channel is missing for this record that's why skip this record.");
		}
		else
		{
			
			$checkClienttrip_flagEntry = "select * from clienttrip_flags where order_no='$order_id'";
		        $execcheck = pg_query($checkClienttrip_flagEntry);
        		if($execcheck)
        		{
                		logMessage($checkClienttrip_flagEntry);
                		$rowscount = pg_fetch_all($execcheck);
                		if($rowscount > 0)
                		{
                        		logMessage("This record is already present in clienttrip flags table");
                		} 
                		else
				{
					$selectquery = "select * from sim_stock_trip where order_no='$order_id'";
					logMessage("Select Query -> ".$selectquery);
					$executeselectquery = pg_query($DBConn,$selectquery);
					$getdata = pg_fetch_all($executeselectquery);
					$simSerialNo = $getdata[0]['simno'];

                        		$insertQueryofClienttripFlag = "insert into clienttrip_flags (order_no, simno, sim_phone_no, tripid) values ('$order_id', '$simSerialNo',(select sim_phone_no from clienttrip where sim_phone_no = (select sim_phone_no from sim_stock where simno='$simSerialNo') LIMIT 1),(select tripid from clienttrip where sim_phone_no = (select sim_phone_no from sim_stock where simno='$simSerialNo') LIMIT 1))";
    
                        		logMessage($insertQueryofClienttripFlag);
		                        $ExecuteInsertQuery = pg_query($insertQueryofClienttripFlag);
                		        if($ExecuteInsertQuery)
		                        {
		                                logMessage("Insert Query of clienttrip flag done successfully for this order".$order_id." and this simno ".$simSerialNo);
                		        }
		                        else
		                        { 
		                                logMessage("Insert Query of clienttrip flag Failed for this order ".$order_id." and this simno ".$simSerialNo);
                		                 logMessage("Error: " . pg_last_error());
		                        }	
                		}
		        }
		        else
		        {
		                logMessage("QueryExecution Failed");
		                logMessage("Error: " . pg_last_error());

		        }

				

			//get Message 
			logMessage("Getting Message ------");
			//$Queryforgettingmessage = "select * from config_values where key ='default_email_message_for_ota_esim';";	
			$Queryforgettingmessage = "select value from (select value, 1 as priority from config_values where name='amazon_customer_OTA_eSIM_activation_required_email_message' and key='".$Saleschannel."_esim' UNION select value ,2 as priority from config_values where name='amazon_customer_OTA_eSIM_activation_required_email_message' and key='default_email_message_for_ota_esim') as subquery ORDER BY priority LIMIT 1";
			logMessage("Get Message Query => ".$Queryforgettingmessage);
			$Executegetmessagequery = pg_query($DBConn,$Queryforgettingmessage);
			$getmessage = pg_fetch_all($Executegetmessagequery);
			$message = $getmessage[0]['value'];

			$message = str_replace('\n',"\n", $message); // Convert literal '\n' to actual newline characters
	                $message = str_replace('<Saleschannel>', $Saleschannel, $message);
			$message = str_replace('<title>',"$title", $message);
			$message = str_replace('<orderno>',"$order_id", $message);
			
 			logMessage("Message ----=> " .$message);
			
			//get Subject
			logMessage("Getting Subject ------");
			//$Queryforgettingsubject = "select * from config_values where key ='default_email_subject_for_ota_esim';";
			$Queryforgettingsubject = "select value from (select value, 1 as priority from config_values where name='amazon_customer_OTA_eSIM_activation_required_email_subject' and key='".$Saleschannel."_esim' UNION select value ,2 as priority from config_values where name='amazon_customer_OTA_eSIM_activation_required_email_subject' and key='default_email_subject_for_ota_esim') as subquery ORDER BY priority LIMIT 1";

                        logMessage("Get Subject Query => ".$Queryforgettingsubject);
                        $Executegetsubjectquery = pg_query($DBConn,$Queryforgettingsubject);
                        $getsubject = pg_fetch_all($Executegetsubjectquery);
                        $subject = $getsubject[0]['value'];

			logMessage("Subject ----=> " .$subject);
			
			logMessage("Calling CreatepdfandSendMail function ....");
			$isDone = CreatepdfandSendMail($subject,$message,$BuyerEmail,$order_id);
			if($isDone)
			{
				logMessage("Email sent Successfully Now Updating the flag");
				$updatequery = "update clienttrip_flags set email_instruction_sent=true where order_no='$order_id'";
				logMessage("Update clienttrip's Flag query -> ".$updatequery);
				$ExecuteUpdateQuery = pg_query($DBConn,$updatequery);
				if($ExecuteUpdateQuery)
				{
					logMessage("Clienttrip's flag Updated");
				}
				else
				{
					logMessage("Clienttrip's flag Updation FAILED");
				}
			}
			else
			{
				logMessage("Failed to sent Email to customer");
			}

		}
		sleep(3);
	}
	}
}
else
{
	logMessage("Query Execution Failed");
}


function generateManualPDF($message, $filePath) {
    // Create new PDF document
    $pdf = new TCPDF();

    // Set document properties
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('TSIM Team');
    $pdf->SetTitle('eSIM Activation Instructions');
    $pdf->SetSubject('Multilingual PDF');
    $pdf->SetMargins(10, 10, 10);
    $pdf->AddPage();

    // Use a TrueType Unicode font (supports all languages)
    $pdf->SetFont('kozminproregular', '', 10); // Japanese/Chinese font

    // Ensure the message is UTF-8 encoded
    $message = mb_convert_encoding($message, 'UTF-8', 'auto');

    // Write the message to the PDF
    $pdf->writeHTML(nl2br($message), true, false, true, false, '');

    // Save the PDF file
    $pdf->Output($filePath, 'F');
}


function CreatepdfandSendMail($subject,$message,$BuyerEmail,$order_id)
{
	logMessage("Inside CreatepdfandSendMail function.");

	$filePath = "/tmp/eSIM_Instructions_".$order_id.".pdf";
	logMessage("File Path => ".$filePath);

	logMessage("Generating PDF FILE ");
	// Generate the PDF
	generateManualPDF($message, $filePath);

	// Send the email with the generated PDF attachment
	//$BuyerEmail = "husain@staff.ownmail.com";
	$body = $message;
	$headers = "From: \"Tsim Team\" <services@tsim.mobi>\r\n";
	//$headers .= "Bcc: husain@staff.ownmail.com,muthuraj@staff.ownmail.com\r\n";

	//$headers .= "Bcc: husain@staff.ownmail.com,alpesh@staff.ownmail.com,deven@staff.ownmail.com\r\n";

	// Read the PDF file content
	$pdfFile = file_get_contents($filePath);
	$pdfEncoded = chunk_split(base64_encode($pdfFile));

	// Define boundary
	$boundary = md5(time());

	// Set headers for email with attachment
	$headers .= "MIME-Version: 1.0\r\n";
	$headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n";


	// Create email content with attachment
	$emailContent = "--$boundary\r\n";
	$emailContent .= "Content-Type: text/plain; charset=UTF-8\r\n";
	$emailContent .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
	$emailContent .= $body . "\r\n";

	// Attach the PDF file
	$emailContent .= "--$boundary\r\n";
	$emailContent .= "Content-Type: application/pdf; name=\"" . basename($filePath) . "\"\r\n";
	$emailContent .= "Content-Transfer-Encoding: base64\r\n";
	$emailContent .= "Content-Disposition: attachment; filename=\"" . basename($filePath) . "\"\r\n\r\n";
	$emailContent .= $pdfEncoded . "\r\n";
	$emailContent .= "--$boundary--";

	// Send the email
	if (mail($BuyerEmail, $subject, $emailContent, $headers,'-fservices@tsim.mobi')) {
	    echo "Email sent successfully! to email - > ".$BuyerEmail;
	    logMessage( "Email sent successfully! to email - > ".$BuyerEmail);
	    return true;
	} else {
	    echo "Failed to send email. to email -> ".$BuyerEmail;
	    logMessage( "Failed to send email. to email -> ".$BuyerEmail);
	    return false;
	}

}


?>
