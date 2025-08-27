import os
import subprocess
import psycopg2
from datetime import datetime, timedelta
import csv
import logging
import argparse

# Configure logging
logging.basicConfig(
    filename='/tmp/amazon_order_processing.log',
    level=logging.INFO,
    format='[%(asctime)s - %(levelname)s ]:  %(message)s'
)

def queryDB(query):
    conn = psycopg2.connect(database='e2fax', user='domains',host ='localhost')
    cursor = conn.cursor()
    try:
        cursor.execute(query)
        if 'select' in query.lower():
            rows = cursor.fetchall()
            logging.info(f"Query executed successfully, number of rows returned: {len(rows)}")
            return rows
        elif 'insert' in query.lower() or 'update' in query.lower():
            conn.commit()
            logging.info(f"Query executed successfully, number of rows affected: {cursor.rowcount}")
            return cursor.rowcount
    except Exception as e:
        logging.error(f"Error executing query: {e}")
    finally:       
        cursor.close()
        conn.close()

# Set up command-line argument parsing
parser = argparse.ArgumentParser(description='Process Amazon order data.')
parser.add_argument('--date', type=str, help='The date for which to process the data in YYYY-MM-DD format.')

args = parser.parse_args()


today = datetime.now().date()
one_year_later = today + timedelta(days=365)

# Check if a date argument is provided
if args.date:
    argument_date = datetime.strptime(args.date, '%Y-%m-%d %H:%M:%S').date()
    logging.info("Processing Date: %s", argument_date)
    # Use the provided date for both start and end of the range
    start_date = argument_date
    end_date_str = argument_date + timedelta(days=1)
else:
    ten_days_before_date = today - timedelta(days=10)
    logging.info("Processing Date: %s", ten_days_before_date)
    # Use the default range of the past 10 days to today
    start_date = ten_days_before_date
    #end_date = today
    today = datetime.now()
    # Set the end of the current day (23:59:59)
    end_date = today.replace(hour=23, minute=59, second=59, microsecond=0)
    # Format the end_date for SQL
    end_date_str = end_date.strftime('%Y-%m-%d %H:%M:%S')



logging.info("Today's Date: %s", today)
logging.info("Start date: %s", start_date)
logging.info("End date is : %s",end_date_str)
# Format the SQL query with the determined date range
query = """
SELECT a.* 
FROM amazon_order_items_view a
LEFT JOIN clienttrip c ON a.amazonorderid = c.order_no
WHERE a.orderstatus in ('Shipped','Pending','Unshipped') 
AND a.purchase_date>= '{0}'
AND a.purchase_date<= '{1}'
AND a.quantityordered>=1 
AND c.order_no IS NULL
AND (a.sellersku ~* 'mob|tmo|att|unlimited-usa-sim-card-t|unlimited-usa-sim-t|unlimited-usa-can-mex-sim' and sellersku !~* 'lyca' and  sellersku ~ 'esim');
""".format(start_date, end_date_str)


result = queryDB(query)
logging.info("Query executed: %s", query)

if result:
     # Directory where you want to save the CSV file
    csv_directory = '/home/domains/amazon_ota_esims'
    logging.info("Csv directory is : %s",csv_directory)
    
    # Ensure the directory exists
    os.makedirs(csv_directory, exist_ok=True)

    # # Generate the file path with the directory
    # csv_file = os.path.join(csv_directory, f'amazon_ordered_esims_{yesterday_date}.csv')
    if start_date == end_date:
        csv_file_name = f'amazon_ordered_ota_esims_{start_date}.csv'
        csv_file = os.path.join(csv_directory,csv_file_name)
    else:
        csv_file_name = f'amazon_ordered_ota_esims_{start_date}_to_{end_date}.csv'
        csv_file = os.path.join(csv_directory,csv_file_name)

    # Specify the header based on the columns you are interested in
    csv_columns = [
        'serialnum','sim_phone_num','pinno','pukno','vendorname','autobook','activation_reqd','reseller','operator','plan_loaded','purchase_price','expiry_date','shipmentID','asin','amazonmarketplace','comment','country','buyer_email'
    ]
    # Create a list of dictionaries from the result
    csv_data = []
    sku_counter = {}  # Dictionary to track SKU counters for each order

    for row in result:
        order_id = row[1]
        quantity = row[24]

        # Initialize the SKU counter for this order if it doesn't exist
        if order_id not in sku_counter:
            sku_counter[order_id] = 0

        # Increment the SKU counter for this order
        sku_counter[order_id] += 1
        j = sku_counter[order_id]  # Use the SKU counter as the additional identifier


        logging.info("quantity for %s : %s",row[1],quantity)    
        for i in range(int(quantity)):
            # Generate unique simno and sim_phone_num by appending the amazonorderid,orderitemid,counter
            #simno = f"{row[1]}_{row[23]}_{i+1}"
            #simno = f"{row[1]}_{i+1}"
            simno = f"{order_id}_{j}_{i+1}"
            sim_phone_num = f"{row[1]}_{row[23]}_{i+1}"
            ##fetch_vendor = """select vendor from get_vendor_from_sku where sku ='{0}';""".format(row[21])
            #fetch_vendor = """select sim_sku_vendor('{0}');""".format(row[21])
            fetch_vendor = """select coalesce(sim_sku_vendor('{0}'),'NA');""".format(row[21])
            vendor_result=queryDB(fetch_vendor)
            if vendor_result:
                vendor_v = vendor_result[0][0]
                if vendor_v == '':
                    vendor_v = 'NA'
                logging.info("Vendor Query executed: %s", fetch_vendor)
                logging.info("Vendor name is: %s",vendor_v)
                csv_data.append({
                    'serialnum': simno,
                    'sim_phone_num': sim_phone_num,
                    'pinno': '0000',
                    'pukno': '00000000',
                    'vendorname': vendor_v,
                    'autobook': 'f',
                    'activation_reqd': 't',
                    'reseller': 'nill',
                    'operator': vendor_v,
                    'plan_loaded': 't',
                    'purchase_price': 0,
                    'expiry_date': one_year_later,
                    'shipmentID': row[20],
                    'asin': row[20],
                    'amazonmarketplace': row[6] if row[6] else row[2].split(".")[-1].upper(),
                    'comment': 'Added By Script For OTA Esim',
                    'country': row[19],
                    "buyer_email": row[0] if row[0] else 'empty'
                })
            else:
                logging.info("sellersku is : %s",row[21])
                logging.info("vendor name is not present")
                continue
    logging.info(csv_data)
    # Write the data to the CSV file
    try:
        with open(csv_file, 'w', newline='') as csvfile:
            writer = csv.DictWriter(csvfile, fieldnames=csv_columns)
            # writer.writeheader()
            writer.writerows(csv_data)
        logging.info(f"CSV file '{csv_file}' created successfully.")
        
        executable_path = '/usr/local/ownmail/bin/simtrip.e'
        if os.path.exists(executable_path):
            command = [executable_path, csv_file, 'services', 'all', '2']
            result = subprocess.run(command)
            if result.returncode == 0:
                logging.info("Subprocess executed successfully.")
            else:
                logging.error(f"Subprocess failed with return code: {result.returncode}")
        else:
            logging.error(f"Executable '{executable_path}' does not exist.")
    except IOError as e:
        logging.info(f"I/O error: {e}")
else:
    logging.info("No data found for the specified query.")

