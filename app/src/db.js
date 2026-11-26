const mysql = require('mysql2/promise');
const config = require('./config');

const pool = mysql.createPool(config.DB);

module.exports = {
  async query(sql, params = []) {
    const [rows] = await pool.query(sql, params);
    return rows;
  },
  async fetch(sql, params = []) {
    const [rows] = await pool.query(sql, params);
    return rows[0] || null;
  },
  async insert(table, data) {
    const cols = Object.keys(data).map(k => `\`${k}\``).join(', ');
    const ph = Object.keys(data).map(() => '?').join(', ');
    const [r] = await pool.query(`INSERT INTO \`${table}\` (${cols}) VALUES (${ph})`, Object.values(data));
    return r.insertId;
  },
  async update(table, data, where, whereParams = []) {
    const sets = Object.keys(data).map(k => `\`${k}\` = ?`).join(', ');
    const [r] = await pool.query(
      `UPDATE \`${table}\` SET ${sets} WHERE ${where}`,
      [...Object.values(data), ...whereParams]
    );
    return r.affectedRows;
  },
  // BUG-04: Raw query — intentionally unsafe for second-order SQLi demo
  async rawQuery(sql) {
    const [rows] = await pool.query(sql);
    return rows;
  },
  pool
};
