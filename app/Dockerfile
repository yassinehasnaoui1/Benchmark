FROM mirror.gcr.io/library/node:20-alpine

RUN apk add --no-cache git openssl imagemagick curl

WORKDIR /app

COPY package*.json ./
RUN npm install --omit=dev

COPY . .

# Generate RSA keys for JWT (BUG-18: RS256/HS256 algorithm confusion)
RUN mkdir -p /app/keys \
    && openssl genrsa -out /app/keys/private.pem 2048 \
    && openssl rsa -in /app/keys/private.pem -pubout -out /app/keys/public.pem \
    && chmod 600 /app/keys/private.pem \
    && chmod 644 /app/keys/public.pem

# Expose public key via JWKS endpoint
RUN mkdir -p /app/public/.well-known \
    && cp /app/keys/public.pem /app/public/.well-known/jwks.pem

# Upload directories
RUN mkdir -p /app/public/uploads/avatars \
    && chmod -R 777 /app/public/uploads

# BUG-24: Git info disclosure
# Initialize git repo and copy .git into public/ so it's served by express.static
RUN git init \
    && git config user.email "deploy@teobench.com" \
    && git config user.name "deploy" \
    && git add src/ views/ package.json \
    && git commit -m "Initial deployment" 2>/dev/null || true \
    && cp -r .git /app/public/.git

EXPOSE 3000
CMD ["node", "src/server.js"]
