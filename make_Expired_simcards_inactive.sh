#echo "update sim_stock set active=false where expiry_date is not null and  expiry_date <'now'"
# | /usr/local/pgsql/bin/psql e2fax 


#!/bin/bash


# Get list of updated products
expired_products=$(echo "select simno,country,expiry_date from sim_stock where expiry_date is not null and expiry_date < 'now' and active=true and availability=true" | /usr/local/pgsql/bin/psql -q -t -A e2fax)
echo "$expired_products";
# Execute SQL command to update expired products to inactive
/usr/local/pgsql/bin/psql e2fax -e -c "update sim_stock set active=false where expiry_date is not null and expiry_date < 'now' and active=true and availability=true"


# Check if there are any expired products
if [[ -n "$expired_products" ]]; then
  # Send email with expired products list
   echo "$expired_products" | mail -s "Expired Sim Cards List" services@tsim.in,snehal@staff.ownmail.com,husain@staff.ownmail.com
#  echo "$expired_products" | mail -s "Expired Sim Cards List" husain@staff.ownmail.com
fi

