#!/usr/bin/env bash
# Run only on the fresh Compose stack created by the hosted smoke job.
set -euo pipefail
[[ ${GITHUB_ACTIONS:-} == true && ${RUNNER_ENVIRONMENT:-} == github-hosted ]]
[[ ${COMPOSE_PROJECT_NAME:-} == release_${GITHUB_RUN_ID}_${GITHUB_RUN_ATTEMPT} ]]
umask 077
tmp=$(mktemp -d)
target=
cleanup() {
  if [[ -n "$target" ]]; then docker rm -fv "$target" >/dev/null; fi
  rm -rf "$tmp"
}
trap cleanup EXIT
source_db() {
  docker compose exec -T db sh -ec 'export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"; exec "$@"' sh "$@"
}
sql() { source_db mysql -uroot -BN repair -e "$1"; }
mailpit=http://127.0.0.1:8025/api/v1/messages
[[ $(sql 'SELECT COUNT(*) FROM users') == 0 ]]
curl -fsS "$mailpit" | jq -e '.total == 0' >/dev/null

# One synthetic status event. Only the running schedule:work process sends mail.
sql "START TRANSACTION;
INSERT INTO users (name,email,role) VALUES ('Fixture','release@example.test','customer');
SET @customer = LAST_INSERT_ID();
INSERT INTO devices(customer_id,brand,model,serial_number) VALUES (@customer,'Test','Unit','SMOKE');
INSERT INTO repair_orders(order_number,device_id,created_by,status,source,fault_description)
VALUES ('RO-SMOKE',LAST_INSERT_ID(),@customer,'Received','walk_in','Test');
INSERT INTO email_notifications(user_id,order_id,type,status,order_status)
VALUES (@customer,LAST_INSERT_ID(),'status_change','queued','Received');
SELECT UTC_TIMESTAMP(),'UTC',status FROM email_notifications;
COMMIT;"
for tick in {1..50}; do
  sent=$(sql "SELECT COUNT(*) FROM email_notifications WHERE status='sent' AND attempts=1 AND sent_at IS NOT NULL")
  if [[ "$sent" == 1 ]]; then break; fi
  sleep 2
done
[[ "$sent" == 1 ]]
sql "SELECT sent_at,'UTC',status,attempts FROM email_notifications"
curl -fsS "$mailpit" | jq -er '
  select(.total == 1) | .messages[0] |
  select(.To[0].Address == "release@example.test" and .Subject == "Repair order update: RO-SMOKE") |
  "Mailpit received at " + .Created'

# Isolate the restore by container, data volume, network and credential.
target=$(docker run -d --network none -e MYSQL_DATABASE=restore_test \
  -e MYSQL_ROOT_PASSWORD="$(openssl rand -hex 24)" mysql:8.4)
restore_db() {
  docker exec -i "$target" sh -ec 'export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"; exec "$@"' sh "$@"
}
for tick in {1..60}; do
  if restore_db mysqladmin -uroot --protocol=tcp -h 127.0.0.1 ping --silent; then break; fi
  sleep 2
done
dump=(mysqldump -uroot --single-transaction --skip-comments --no-tablespaces --set-gtid-purged=OFF --order-by-primary)
source_db "${dump[@]}" repair > "$tmp/backup.sql"
echo "Synthetic snapshot UTC $(date -u +%FT%TZ)"
restore_db mysql -uroot restore_test < "$tmp/backup.sql"
restore_db "${dump[@]}" restore_test > "$tmp/restored.sql"
cmp "$tmp/backup.sql" "$tmp/restored.sql"
# Counts are exact, not InnoDB estimates.
sql 'SHOW TABLES' > "$tmp/tables"
while read -r table; do
  [[ $table =~ ^[a-z_]+$ ]]
  echo "SELECT '$table', COUNT(*) FROM \`$table\`;"
done < "$tmp/tables" > "$tmp/counts.sql"
source_db mysql -uroot -BN repair < "$tmp/counts.sql" > "$tmp/before"
restore_db mysql -uroot -BN restore_test < "$tmp/counts.sql" > "$tmp/after"
cmp "$tmp/before" "$tmp/after"
awk '{rows += $2} END {print "Restore matched schema, data and counts:", NR, "tables,", rows, "rows"}' "$tmp/after"
echo "Isolated restore UTC $(date -u +%FT%TZ)"
