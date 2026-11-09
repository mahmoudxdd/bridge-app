FROM node:20-alpine

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY . .

EXPOSE 4201

CMD ["npm", "start", "--", "--host", "0.0.0.0", "--port", "4201"]
