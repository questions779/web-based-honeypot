#!/bin/sh
set -e

# 定义清理函数
cleanup() {
    echo "收到终止信号，优雅停止服务..."
    kill -TERM "$php_fpm_pid" 2>/dev/null
    kill -TERM "$log_processor_pid" 2>/dev/null
    kill -TERM "$filebeat_pid" 2>/dev/null
    kill -TERM "$apache_pid" 2>/dev/null
    wait "$php_fpm_pid" "$log_processor_pid" "$filebeat_pid" "$apache_pid"
    exit 0
}

# 捕获信号
trap cleanup TERM INT

# 初始化环境
mkdir -p /run/php /var/log/php-fpm
chown www-data:www-data /run/php /var/log/php-fpm
chmod 775 /run/php
rm -f /run/php/php8.2-fpm.sock
rm -f /usr/local/apache2/logs/httpd.pid
touch /var/log/php-fpm/slow.log
chown www-data:www-data /var/log/php-fpm/slow.log

# 启动PHP-FPM（带日志重定向）
echo "Starting PHP-FPM..."
/usr/sbin/php-fpm8.2 --nodaemonize --force-stderr > /var/log/php-fpm.log 2>&1 &
php_fpm_pid=$!

# 等待socket就绪（原逻辑不变）
timeout=10
while [ ! -S /run/php/php8.2-fpm.sock ] && [ $timeout -gt 0 ]; do
    if ! kill -0 "$php_fpm_pid" 2>/dev/null; then
        echo "PHP-FPM启动失败！日志："
        cat /var/log/php-fpm.log
        exit 1
    fi
    sleep 1
    timeout=$((timeout-1))
done
chown www-data:www-data /run/php/php8.2-fpm.sock
chmod 660 /run/php/php8.2-fpm.sock

# 启动其他服务（记录PID）
echo "Starting log processor..."
python3 /app/preprocess-modsec-log.py &
log_processor_pid=$!

echo "Starting Filebeat..."
filebeat -e -c /etc/filebeat/filebeat.yml -d "publish" &
filebeat_pid=$!

# 主进程（Apache）
echo "Starting Apache..."
apachectl -D FOREGROUND &
apache_pid=$!

# 等待所有进程
wait "$php_fpm_pid" "$log_processor_pid" "$filebeat_pid" "$apache_pid"

# 如果意外退出，触发清理
cleanup
