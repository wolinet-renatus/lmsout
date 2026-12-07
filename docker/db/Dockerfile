FROM mariadb:10.11

LABEL org.opencontainers.image.title="OUT MariaDB Multi-Schema Database" \
      org.opencontainers.image.description="MariaDB 10.11 initialized cleanly for lmsout_db and moodle_db on out-bridge" \
      org.opencontainers.image.vendor="The Open University of Tanzania (OUT) - IEMT" \
      org.opencontainers.image.source="https://github.com/wolinet-renatus/lmsout" \
      org.opencontainers.image.licenses="GPL-2.0-only"

COPY docker/db/init.sql /docker-entrypoint-initdb.d/01-init.sql
RUN chmod 644 /docker-entrypoint-initdb.d/01-init.sql
