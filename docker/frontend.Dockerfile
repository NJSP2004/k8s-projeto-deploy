FROM nginx:1.28-alpine

RUN rm /etc/nginx/conf.d/default.conf

COPY app/frontend/ /usr/share/nginx/html/

COPY docker/nginx.conf /etc/nginx/conf.d/default.conf

EXPOSE 80