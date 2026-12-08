# syntax=docker/dockerfile:1
# Official SearXNG image. Pin a version tag via --build-arg for reproducibility.
ARG SEARXNG_IMAGE=docker.io/searxng/searxng:latest
FROM ${SEARXNG_IMAGE}

# Render (and most container hosts) require the HTTP server to listen on
# 0.0.0.0 and on the port supplied in $PORT (Render default: 10000).
# The official image uses Granian; GRANIAN_HOST / GRANIAN_PORT are its knobs.
ENV GRANIAN_HOST=0.0.0.0

COPY --chown=977:977 docker/entrypoint.sh /usr/local/bin/searxng-render-entrypoint.sh
RUN chmod 755 /usr/local/bin/searxng-render-entrypoint.sh \
 && mkdir -p /etc/searxng \
 && chown 977:977 /etc/searxng

COPY --chown=977:977 searxng/settings.yml /etc/searxng/settings.yml
COPY --chown=977:977 searxng/limiter.toml /etc/searxng/limiter.toml

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/searxng-render-entrypoint.sh"]
