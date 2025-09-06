# 基础镜像
FROM owasp/modsecurity-crs:apache

# 切换到root用户
USER root

# 1. 更新软件包列表
RUN apt update

# set chinese language
RUN apt-get update && apt-get install -y locales && \
    rm -rf /var/lib/apt/lists/* && \
    sed -i '/zh_CN.UTF-8/s/^# //g' /etc/locale.gen && \
    locale-gen zh_CN.UTF-8 && \
    update-locale LANG=zh_CN.UTF-8

ENV LANG zh_CN.UTF-8
ENV LC_ALL zh_CN.UTF-8

# 2. 安装基础工具和PHP-FPM
RUN apt-get update && \
    apt install -y \
    wget \
    nano \
    curl \
    python3-watchdog \
    php8.2-fpm \
    php8.2-cli \
    php8.2-mysql
# 3. 安装并配置fcgid模块（针对自定义Apache路径）
RUN apt install -y libapache2-mod-fcgid && \
    # 先删除可能已存在的链接文件
    rm -f /usr/local/apache2/modules/mod_fcgid.so && \
    rm -f /usr/local/apache2/modules/mod_proxy.so && \
    rm -f /usr/local/apache2/modules/mod_proxy_fcgi.so && \
    ln -s /usr/lib/apache2/modules/mod_fcgid.so /usr/local/apache2/modules/ && \
    ln -s /usr/lib/apache2/modules/mod_proxy.so /usr/local/apache2/modules/ && \
    ln -s /usr/lib/apache2/modules/mod_proxy_fcgi.so /usr/local/apache2/modules/

# 4. 创建PHP运行目录
RUN mkdir -p /run/php

# 5. 复制PHP-FPM配置文件
COPY www.conf /etc/php/8.2/fpm/pool.d/www.conf

# 6. 复制Apache主配置
COPY httpd.conf /usr/local/apache2/conf/httpd.conf

# 7. 配置Apache使用PHP-FPM
RUN echo "LoadModule fcgid_module modules/mod_fcgid.so" >> /usr/local/apache2/conf/httpd.conf && \
    echo "LoadModule proxy_module modules/mod_proxy.so" >> /usr/local/apache2/conf/httpd.conf && \
    echo "LoadModule proxy_fcgi_module modules/mod_proxy_fcgi.so" >> /usr/local/apache2/conf/httpd.conf && \
    echo "<FilesMatch \.php$>" >> /usr/local/apache2/conf/httpd.conf && \
    echo "    SetHandler \"proxy:unix:/run/php/php8.2-fpm.sock|fcgi://localhost/\"" >> /usr/local/apache2/conf/httpd.conf && \
    echo "</FilesMatch>" >> /usr/local/apache2/conf/httpd.conf && \
    echo "DirectoryIndex index.php index.html" >> /usr/local/apache2/conf/httpd.conf

# 8. 清理缓存
RUN rm -rf /var/lib/apt/lists/*

# 9. 复制ModSecurity配置文件
COPY include.conf /etc/modsecurity.d/
# 10. 安装Filebeat
RUN wget https://artifacts.elastic.co/downloads/beats/filebeat/filebeat-8.9.0-amd64.deb && \
    dpkg -i filebeat-8.9.0-amd64.deb && \
    rm filebeat-8.9.0-amd64.deb

# 11. 复制Filebeat配置
COPY filebeat.yml /etc/filebeat/filebeat.yml
RUN chmod go-w /etc/filebeat/filebeat.yml

# 12. 复制入口脚本
COPY modsec_entry.sh /
RUN chmod +x /modsec_entry.sh

# 13. 复制网页文件
#COPY robots.txt /usr/local/apache2/htdocs/
#COPY index.html /usr/local/apache2/htdocs/
#COPY login.html /usr/local/apache2/htdocs/

# 14. 复制ModSecurity扩展配置
COPY modsecurity-extension.conf /app/modsecurity-extension.conf
COPY preprocess-modsec-log.py /app/preprocess-modsec-log.py

# 15. 创建日志文件
RUN touch /var/log/modsec_audit_processed.log

# 16. 合并ModSecurity配置
RUN cat /app/modsecurity-extension.conf >> /etc/modsecurity.d/modsecurity.conf

# 17. 暴露端口
EXPOSE 80/tcp 8080/tcp 8000/tcp 8888/tcp

COPY httpd-logging-after-modsec.conf /usr/local/apache2/conf/extra/

RUN  mkdir -p /var/modsec_upload/tmp /var/modsec_upload/upload \
     && chown www-data:www-data /var/modsec_upload/tmp /var/modsec_upload/upload \
     && chmod 700 /var/modsec_upload/tmp /var/modsec_upload/upload
# 18. 设置启动命令
CMD ["/modsec_entry.sh"]
COPY modsecurity.conf /etc/modsecurity.d/modsecurity.conf
