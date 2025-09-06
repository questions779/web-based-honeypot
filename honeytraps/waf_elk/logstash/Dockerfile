FROM logstash:7.5.1
WORKDIR /app/
COPY ./ /app
COPY ./pipeline /usr/share/logstash/pipeline
COPY ./filebeat_geo_template.json /usr/share/logstash/filebeat_geo_template.json
USER root
EXPOSE 5044
 
