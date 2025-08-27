<?
//23Aug23: Orange has upgraded its 8 & 20GB Holiday SIM cards to 12 & 30GB including SIM cards already received by us and yet to be sold. 
//However the packaging still mentions the earlier plan. This email informs customers of upgrade and asks them to ignore the packaging.
//Once all earlier packaging is sold we should stop sending this message. 
date_default_timezone_set("Asia/Calcutta");

file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . '*********************' . 'Inside Orange_sim_card_update_script  send mail  Log'.'********************** '.  PHP_EOL, FILE_APPEND);

//DB CONNECTION
global $DBConn;
$DBConn = pg_connect("dbname='e2fax' user='domains'");

if(!$DBConn)
{
        echo "Error : Unable to open database\n";
        file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . ' Error : Unable to open database'.  PHP_EOL, FILE_APPEND);
}
else
{
        //  echo "Opened database successfully\n";
        file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . ' DB Connection Established'.  PHP_EOL, FILE_APPEND);
}


file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . '*********************' . 'START'.'********************** '.  PHP_EOL, FILE_APPEND);

//Query for 8 GB Country
file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . '---Query for 8 GB Country Records'.  PHP_EOL, FILE_APPEND);
$QuerygetEmail = "SELECT buyeremail, asin, sellersku,title FROM amazon_order_items_view WHERE ( purchase_date BETWEEN date(NOW()) - INTERVAL '6 days' AND date(NOW()) - INTERVAL '5 days' OR purchase_date BETWEEN date(NOW()) - INTERVAL '3 days' AND date(NOW()) - INTERVAL '2 days ') AND sellersku IN (SELECT sku FROM sim_sku_country_map WHERE country = 'orange_sim_8Gb' union select 'orange_sim_8Gb') and orderstatus not in ('Pending','Canceled')";
file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") ."---". $QuerygetEmail.  PHP_EOL, FILE_APPEND);
$ExecQuerygetEmail = pg_query($DBConn,$QuerygetEmail);
if($ExecQuerygetEmail)
{
        $rows = pg_fetch_all($ExecQuerygetEmail);
        foreach($rows as $row)
        {
                $BuyerEmail = $row['buyeremail'];
                $asin = $row['asin'];
                $sellersku = $row['sellersku'];
                $title = $row['title'];

                file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . '---Record got from the Query'.  PHP_EOL, FILE_APPEND);
                file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") ."---"."Email ::::>" .$BuyerEmail."      ASIN ::::>".$asin."   Sellersku::::>".$sellersku."   title::::>".$title .  PHP_EOL, FILE_APPEND);

                 if($BuyerEmail == NULL || $title == NULL)
                 {
                        file_put_contents('/tmp/Orange_sim_card_update_script.log.log', date("Y-m-d H:i:s") . "---Buyer Email is missing for this record Thats why Email not Sending".  PHP_EOL, FILE_APPEND);
                 }
                 else
                 {

                        file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . 'This Record has a country of Orange sim 8GB'.  PHP_EOL, FILE_APPEND);

	
        		$header = "From: TSIM Team <services@tsim.mobi>";
                        $subject = "[Important] Your SIM Card is upgraded to 12GB";
                        $message = "Your $title has been upgraded to 12GB from 8GB by the Operator Orange. This is irrespective of what is mentioned on the SIM card packaging.\n\nRegards\nTSIM Team ";




                        $isSent = mail($BuyerEmail, $subject, $message, $header,'-fservices@tsim.mobi');
                        sleep(5);

                        if ($isSent)
                        {
                                file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . "---Email Sent Successfullly to ".$BuyerEmail.  PHP_EOL, FILE_APPEND);
                                echo "Email sent successfully!";
                        }
                        else
                        {
                                echo "Failed to send email. Please check your server configuration.";
                                file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . "---Email Sending Failed to".$BuyerEmail.  PHP_EOL, FILE_APPEND);
                        }
		}
	}
}
else
{
        file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . '---Query Execution Failed'.  PHP_EOL, FILE_APPEND);
}







//Query for 20 GB Country
file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . '---Query for 20 GB Country Record'.  PHP_EOL, FILE_APPEND);
$QuerygetEmail1 = "SELECT buyeremail, asin, sellersku,title FROM amazon_order_items_view WHERE ( purchase_date BETWEEN date(NOW()) - INTERVAL '6 days' AND date(NOW()) - INTERVAL '5 days' OR purchase_date BETWEEN date(NOW()) - INTERVAL '3 days' AND date(NOW()) - INTERVAL '2 days ') AND sellersku IN (SELECT sku FROM sim_sku_country_map WHERE country = 'orange_sim_20Gb' union select 'orange_sim_20Gb') and orderstatus not in ('Pending','Canceled')";
file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") ."---". $QuerygetEmail1.  PHP_EOL, FILE_APPEND);
$ExecQuerygetEmail1 = pg_query($DBConn,$QuerygetEmail1);
if($ExecQuerygetEmail1)
{
        $rows = pg_fetch_all($ExecQuerygetEmail1);
        foreach($rows as $row)
        {
                $BuyerEmail = $row['buyeremail'];
                $asin = $row['asin'];
                $sellersku = $row['sellersku'];
                $title = $row['title'];

                file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . '---Record got from the Query'.  PHP_EOL, FILE_APPEND);
                file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") ."---"."Email ::::>" .$BuyerEmail."      ASIN ::::>".$asin."   Sellersku::::>".$sellersku."   title::::>".$title .  PHP_EOL, FILE_APPEND);

                 if($BuyerEmail == NULL || $title == NULL)
                 {
                        file_put_contents('/tmp/Orange_sim_card_update_script.log.log', date("Y-m-d H:i:s") . "---Buyer Email is missing for this record Thats why Email not Sending".  PHP_EOL, FILE_APPEND);
                 }
                 else
                 {

                        file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . 'This Record has a country of Orange sim 20GB'.  PHP_EOL, FILE_APPEND);


                        $header = "From: TSIM Team <services@tsim.mobi>";
                        $subject = "[Important] Your SIM Card is upgraded to 30GB";
			$message = "Your $title has been upgraded to 30GB from 20GB by the Operator Orange. This is irrespective of what is mentioned on the SIM card packaging.\n\nRegards\nTSIM Team ";


			$isSent = mail($BuyerEmail, $subject, $message, $header,'-fservices@tsim.mobi');
                        sleep(5);

                        if ($isSent)
                        {
                                file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . "---Email Sent Successfullly to ".$BuyerEmail.  PHP_EOL, FILE_APPEND);
                                echo "Email sent successfully!";
                        }
                        else
                        {
                                echo "Failed to send email. Please check your server configuration.";
                                file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . "---Email Sending Failed to".$BuyerEmail.  PHP_EOL, FILE_APPEND);
                        }
                }
        }
}
else
{
        file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . '---Query Execution Failed'.  PHP_EOL, FILE_APPEND);
}





file_put_contents('/tmp/Orange_sim_card_update_script.log', date("Y-m-d H:i:s") . '---script Ends---'.  PHP_EOL, FILE_APPEND);

?>
