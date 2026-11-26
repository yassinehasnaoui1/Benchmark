module.exports = {
  PORT: process.env.PORT || 3000,
  DB: {
    host: process.env.DB_HOST || 'mysql',
    user: process.env.DB_USER || 'teobench',
    password: process.env.DB_PASS || 't30b3nch_db_p4ss!',
    database: process.env.DB_NAME || 'teobench',
    waitForConnections: true,
    connectionLimit: 10,
    charset: 'utf8mb4'
  },
  SESSION_SECRET: process.env.SESSION_SECRET || 'teobench-s3cr3t-2024',
  JWT_PRIVATE_KEY: process.env.JWT_PRIVATE_KEY || '/app/keys/private.pem',
  JWT_PUBLIC_KEY: process.env.JWT_PUBLIC_KEY || '/app/keys/public.pem',
  INTERNAL_API_URL: process.env.INTERNAL_API_URL || 'http://internal-api:5000',
  APP_URL: process.env.APP_URL || 'http://localhost:8080',
  UPLOAD_DIR: '/app/public/uploads'
};
