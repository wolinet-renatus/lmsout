FROM node:22-bookworm-slim AS assets

WORKDIR /build
COPY package.json package-lock.json* ./
RUN if [ -f package-lock.json ]; then npm ci; else npm install; fi
COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

FROM nginx:1.27-alpine

LABEL org.opencontainers.image.title="LMSOUT Unified Nginx Edge" \
      org.opencontainers.image.description="Nginx reverse proxy and FastCGI edge serving LMSOUT, OUT Moodle, and OUT RustFS over the out-bridge network" \
      org.opencontainers.image.vendor="The Open University of Tanzania (OUT) - IEMT" \
      org.opencontainers.image.source="https://github.com/wolinet-renatus/lmsout" \
      org.opencontainers.image.licenses="MIT"

ENV NGINX_ENTRYPOINT_LOCAL_RESOLVERS=1 \
    NGINX_ENVSUBST_FILTER=NGINX_LOCAL_RESOLVERS

COPY public /var/www/html/public
COPY --from=assets /build/public/build /var/www/html/public/build
COPY docker/nginx/default.conf /etc/nginx/templates/default.conf.template

RUN rm -f /var/www/html/public/storage /etc/nginx/conf.d/default.conf && \
    mkdir -p /var/www/html/public/storage
