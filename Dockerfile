FROM php:8.2-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
    python3 \
    python3-pip \
    python3-venv \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY . /app

RUN if [ -f ia/requirements.txt ]; then \
      pip3 install --no-cache-dir --break-system-packages -r ia/requirements.txt; \
    fi

EXPOSE 8000

CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-8000} -t ."]
