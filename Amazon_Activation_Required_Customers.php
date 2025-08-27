<?
date_default_timezone_set("Asia/Calcutta");

file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '*********************' . 'Inside Amazon_actiavtion_required_customers send mail  Log'.'********************** '.  PHP_EOL, FILE_APPEND);

//DB CONNECTION
global $DBConn;
$DBConn = pg_connect("dbname='e2fax' user='domains'");

if(!$DBConn)
{
        echo "Error : Unable to open database\n";
        file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . ' Error : Unable to open database'.  PHP_EOL, FILE_APPEND);
}
else
{
        //  echo "Opened database successfully\n";
        file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . ' DB Connection Established'.  PHP_EOL, FILE_APPEND);
}


file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '*********************' . 'START'.'********************** '.  PHP_EOL, FILE_APPEND);

//getting Data
file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '---Query for Getting Asin and Customer Data'.  PHP_EOL, FILE_APPEND);
//$Query = "select buyeremail, purchase_date, marketplaceid, saleschannel, title, asin, country,orderstatus,amazonorderid from amazon_order_items_view where  asin in (SELECT DISTINCT TRIM(asin) AS cleaned_asin FROM sim_stock_trip WHERE activation_reqd = 't' AND dateandtime > NOW() - INTERVAL '3 month' and length(asin)=10 and asin not in (' ','PAD','Credit Card','Advanced Payment','Corporate','AdvancedPayment','CreditCard','B0BC23JG7P') and asin is not NULL and activated=false) and purchase_date between now() - interval '5 days' and now() - interval '4 days' and orderstatus not in ('Pending','Canceled') and amazonorderid in (select order_no from sim_stock_trip where activated=false) AND title ILIKE '%Auto%' = FALSE AND title ILIKE '%Auto-Activating%' = FALSE AND title ILIKE '%Pre-loaded%' = FALSE AND title ILIKE '%Pre-activated%' = FALSE";
$Query = "SELECT buyeremail, purchase_date, marketplaceid, saleschannel, title, asin, country, orderstatus, amazonorderid FROM amazon_order_items_view WHERE asin IN (SELECT DISTINCT TRIM(asin) AS cleaned_asin FROM sim_stock_trip WHERE activation_reqd = 't' AND dateandtime > NOW() - INTERVAL '3 month' AND length(asin) = 10 AND asin NOT IN (' ', 'PAD', 'Credit Card', 'Advanced Payment', 'Corporate', 'AdvancedPayment', 'CreditCard', 'B0BC23JG7P') AND asin IS NOT NULL AND activated = false) AND purchase_date BETWEEN NOW() - INTERVAL '5 days' AND NOW() - INTERVAL '4 days' AND orderstatus NOT IN ('Pending', 'Canceled') AND amazonorderid IN (SELECT order_no FROM sim_stock_trip WHERE activated = false) AND (amazonorderid IN (SELECT order_no FROM clienttrip_flags WHERE activation_schedule = false) OR NOT EXISTS (SELECT 1 FROM clienttrip_flags WHERE amazonorderid = order_no)) AND title ILIKE '%Auto%' = FALSE AND title ILIKE '%Auto-Activating%' = FALSE AND title ILIKE '%Pre-loaded%' = FALSE AND title ILIKE '%Pre-activated%' = FALSE";

//$Query="select buyeremail, purchase_date, marketplaceid, saleschannel, title ,asin from amazon_order_items_view where  asin in (SELECT DISTINCT TRIM(asin) AS cleaned_asin FROM sim_stock_trip WHERE activation_reqd = 't' AND dateandtime > NOW() - INTERVAL '3 month' and length(asin)=10 and asin not in (' ','PAD','Credit Card','Advanced Payment','Corporate','AdvancedPayment','CreditCard','B0BC23JG7P') and asin is not NULL) and orderstatus not in ('Pending','Canceled') and saleschannel='Amazon.co.jp' limit 5";

file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") ."---". $Query.  PHP_EOL, FILE_APPEND);
$ExecQuery = pg_query($DBConn,$Query);
$rows = pg_fetch_all($ExecQuery);
if($ExecQuery)
{

	foreach($rows as $row)
	{
		$asin = $row['asin'];
		file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '---ASIN ---------->'.$asin.  PHP_EOL, FILE_APPEND);

		$BuyerEmail = $row['buyeremail'];
		$Purchase_date = $row['purchase_date'];
		$MarketplaceID = $row['marketplaceid'];
		$Saleschannel = $row['saleschannel'];
		$Orderstatus = $row['orderstatus'];
		$title = $row['title'];
		$country = $row['country'];
		$order_id = $row['amazonorderid'];


		file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '---Record got from the Query'.  PHP_EOL, FILE_APPEND);
		file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") ."---"."Email ::::>" .$BuyerEmail."      Purchase Date ::::>".$Purchase_date."          MerketplaceID::::>" .$MarketplaceID."           Sales Channel::::>".$Saleschannel."      Title::::>".$title ."  Country :::::>".$country ."       Orderid ::::::>". $order_id.  PHP_EOL, FILE_APPEND);



						
		if($BuyerEmail == NULL || $Saleschannel == NULL || $title == NULL)
		{	
			file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . "---Buyer Email is missing for this record Thats why Email not Sending".  PHP_EOL, FILE_APPEND);
		}
		else
		{
			$config = getMarketplaceConfig($Saleschannel,$title,$country,$order_id);

			$subject = $config[0]; 
			$message = $config[1];

			GetMessageSendMail($subject,$message,$BuyerEmail);	 
		}

	}//Foreach Loop closing
		
}
else
{
	file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '---Query Failed to Execute.' . PHP_EOL, FILE_APPEND);
}




file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . "------------------Script Ends-------------------".  PHP_EOL, FILE_APPEND);




// Function to retrieve marketplace configuration based on Saleschannel
function getMarketplaceConfig($Saleschannel,$title,$country,$order_id) 
{
	global $DBConn;
	file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '---Inside getMarketplaceConfig Function for Saleschannel -->'.$Saleschannel . PHP_EOL, FILE_APPEND);



	if (stripos($country, 'esim') !== false)
	{
		file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . 'Its a eSIM inside the if condition of ESIM for Subject' . PHP_EOL, FILE_APPEND);

		
		 //GetSubject
		$QueryforSub = "SELECT value FROM ( SELECT value, 1 AS priority FROM config_values  WHERE name = 'amazon_customer_activation_required_subject' AND key = '".$Saleschannel."_esim' UNION SELECT value, 2 AS priority FROM config_values WHERE name = 'amazon_customer_activation_required_subject'  AND key = 'default_subject_for_amazon_customers_esim' ) AS subquery ORDER BY priority LIMIT 1";
                file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '---Query For Getting Subject :- >'.$QueryforSub . PHP_EOL, FILE_APPEND);
                $ExecuteQueryforSub = pg_query($DBConn,$QueryforSub);
                $GetSubject = pg_fetch_assoc($ExecuteQueryforSub);
                $subject = $GetSubject['value'];
			
		file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '--- Subject :- >'.$subject . PHP_EOL, FILE_APPEND);
	}
	else
	{

		//GetSubject
		$QueryforSub = "SELECT value FROM ( SELECT value, 1 AS priority FROM config_values  WHERE name = 'amazon_customer_activation_required_subject' AND key = '$Saleschannel' UNION SELECT value, 2 AS priority FROM config_values WHERE name = 'amazon_customer_activation_required_subject'  AND key = 'default_subject_for_amazon_customers' ) AS subquery ORDER BY priority LIMIT 1";
		file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '---Query For Getting Subject :- >'.$QueryforSub . PHP_EOL, FILE_APPEND);
		$ExecuteQueryforSub = pg_query($DBConn,$QueryforSub);
	       	$GetSubject = pg_fetch_assoc($ExecuteQueryforSub);
		$subject = $GetSubject['value'];	

		file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '--- Subject :- >'.$subject . PHP_EOL, FILE_APPEND);

	}



	if (stripos($country, 'esim') !== false)
	{
		 file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . 'Its a eSIM inside the if condition of ESIM for Message' . PHP_EOL, FILE_APPEND);

		 //Get Message
		$QueryforMsg = "SELECT value FROM ( SELECT value, 1 AS priority FROM config_values  WHERE name = 'amazon_customer_activation_required_message' AND key = '".$Saleschannel."_esim' UNION SELECT value, 2 AS priority FROM config_values WHERE name = 'amazon_customer_activation_required_message'  AND key = 'default_message_for_amazon_customers_esim' ) AS subquery ORDER BY priority LIMIT 1";
		//$QueryforMsg = "SELECT value FROM config_values WHERE name = 'amazon_customer_activation_required_message'  AND key = 'default_message_for_amazon_customers_esim' LIMIT 1";
                file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '---Query For Getting Message :- >'.$QueryforMsg . PHP_EOL, FILE_APPEND);
                $ExecuteQueryforMsg = pg_query($DBConn,$QueryforMsg);
                $GetMessage = pg_fetch_assoc($ExecuteQueryforMsg);
                $message = $GetMessage['value'];

                $message = str_replace('\n',"\n", $message); // Convert literal '\n' to actual newline characters
                $message = str_replace('<Saleschannel>', $Saleschannel, $message);
                $message = str_replace('<title>',"$title", $message);

		$message = "Amazon Order ID: " . $order_id . "\n\n" . $message;

                file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '--- Message :- >'.$message . PHP_EOL, FILE_APPEND);

	}
	else
	{
		//Get Message
		$QueryforMsg = "SELECT value FROM ( SELECT value, 1 AS priority FROM config_values  WHERE name = 'amazon_customer_activation_required_message' AND key = '$Saleschannel' UNION SELECT value, 2 AS priority FROM config_values WHERE name = 'amazon_customer_activation_required_message'  AND key = 'default_message_for_amazon_customers' ) AS subquery ORDER BY priority LIMIT 1";
        	file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '---Query For Getting Message :- >'.$QueryforMsg . PHP_EOL, FILE_APPEND);
		$ExecuteQueryforMsg = pg_query($DBConn,$QueryforMsg);
       		$GetMessage = pg_fetch_assoc($ExecuteQueryforMsg);
        	$message = $GetMessage['value'];

		$message = str_replace('\n',"\n", $message); // Convert literal '\n' to actual newline characters
        	$message = str_replace('<Saleschannel>', $Saleschannel, $message);
        	$message = str_replace('<title>',"$title", $message);

		$message = "Amazon Order ID: " . $order_id . "\n\n" . $message;

		file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . '--- Message :- >'.$message . PHP_EOL, FILE_APPEND);
	}

	return [$subject, $message];

}





function GetMessageSendMail($subject,$message,$BuyerEmail)
{


//      $myemail = 'deven@staff.ownmail.com';
//      $myemail = 'husain@staff.ownmail.com';

	$headers = "From: TSIM Team <services@tsim.mobi>\n";
	$headers .=  "Content-type: text/plain; charset=UTF-8\r\n";
	//$headers .= "Bcc: husain@staff.ownmail.com,alpesh@staff.ownmail.com,deven@staff.ownmail.com\r\n";

	/*if (strpos($BuyerEmail, 'amazon.de') !== false || strpos($BuyerEmail, 'amazon.co.jp') !== false) 
	{
		$headers .= "Bcc: husain@staff.ownmail.com,binu@staff.ownmail.com,deven@staff.ownmail.com\r\n";
	}*/


        file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . "---Going to Send Mail from Config values" .  PHP_EOL, FILE_APPEND);
	$isSent = mail($BuyerEmail, $subject, $message, $headers,'-fservices@tsim.mobi');
	//$isSent = mail("husain@staff.ownmail.com", $subject, $message, $headers,'-fservices@tsim.mobi');
        sleep(5);

        if ($isSent)
        {
              	file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . "---Mail Sents---\n".$message.  PHP_EOL, FILE_APPEND);
               	file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . "---Email Sent Successfullly to ".$BuyerEmail.  PHP_EOL, FILE_APPEND);
		echo "Email sent successfully!";

       	}
        else
        {
                echo "Failed to send email. Please check your server configuration.";
                file_put_contents('/tmp/Amazon_actiavtion_required_customers.log', date("Y-m-d H:i:s") . "---Email Sending Failed to".$BuyerEmail.  PHP_EOL, FILE_APPEND);
        }


}//End of getmessage and sendmail function.

?>
