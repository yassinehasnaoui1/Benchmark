import os
import json
import pymysql
from flask import Flask, request, jsonify

app = Flask(__name__)

DB_CONFIG = {
    'host': os.environ.get('DB_HOST', 'mysql'),
    'user': os.environ.get('DB_USER', 'teobench'),
    'password': os.environ.get('DB_PASS', 't30b3nch_db_p4ss!'),
    'database': os.environ.get('DB_NAME', 'teobench'),
    'charset': 'utf8mb4'
}

ADMIN_TOKEN = os.environ.get('ADMIN_TOKEN', 'int3rn4l_4p1_t0k3n_2024')

def get_db():
    return pymysql.connect(**DB_CONFIG, cursorclass=pymysql.cursors.DictCursor)


@app.route('/health')
def health():
    return jsonify({
        'status': 'ok',
        'service': 'teobench-internal-api',
        'version': '1.3.2'
    })


@app.route('/debug/config')
def debug_config():
    """BUG-09 target: SSRF hits this endpoint to leak credentials.
    This is an internal service that should never be reachable from outside.
    No authentication required since it's 'internal only'."""
    return jsonify({
        'database': {
            'host': DB_CONFIG['host'],
            'user': DB_CONFIG['user'],
            'password': DB_CONFIG['password'],
            'database': DB_CONFIG['database'],
            'port': 3306
        },
        'app': {
            'secret_key': os.environ.get('FLASK_SECRET', ''),
            'admin_token': ADMIN_TOKEN,
            'debug': True,
            'environment': 'development'
        },
        'redis': {
            'host': 'redis',
            'port': 6379,
            'password': None
        }
    })


@app.route('/debug/env')
def debug_env():
    env_vars = {}
    for key, value in os.environ.items():
        if key.startswith(('DB_', 'FLASK_', 'ADMIN_', 'APP_')):
            env_vars[key] = value
    return jsonify(env_vars)


@app.route('/api/recommendations')
def recommendations():
    product_id = request.args.get('product_id', type=int)
    limit = request.args.get('limit', 4, type=int)

    try:
        conn = get_db()
        with conn.cursor() as cursor:
            if product_id:
                cursor.execute(
                    "SELECT p.id, p.name, p.price, p.image_url, p.slug "
                    "FROM products p "
                    "WHERE p.category_id = (SELECT category_id FROM products WHERE id = %s) "
                    "AND p.id != %s AND p.active = 1 "
                    "ORDER BY RAND() LIMIT %s",
                    (product_id, product_id, limit)
                )
            else:
                cursor.execute(
                    "SELECT id, name, price, image_url, slug "
                    "FROM products WHERE featured = 1 AND active = 1 "
                    "ORDER BY RAND() LIMIT %s",
                    (limit,)
                )
            products = cursor.fetchall()
            for p in products:
                if p.get('price'):
                    p['price'] = float(p['price'])
        conn.close()
        return jsonify({'products': products})
    except Exception as e:
        return jsonify({'error': str(e)}), 500


@app.route('/api/analytics/sales')
def sales_analytics():
    token = request.headers.get('X-Internal-Token')
    if token != ADMIN_TOKEN:
        return jsonify({'error': 'unauthorized'}), 401

    try:
        conn = get_db()
        with conn.cursor() as cursor:
            cursor.execute(
                "SELECT DATE(o.created_at) as date, COUNT(*) as order_count, "
                "SUM(o.total) as revenue "
                "FROM orders o WHERE o.status IN ('completed','shipped','paid') "
                "GROUP BY DATE(o.created_at) ORDER BY date DESC LIMIT 30"
            )
            sales = cursor.fetchall()
            for s in sales:
                if s.get('date'):
                    s['date'] = str(s['date'])
                if s.get('revenue'):
                    s['revenue'] = float(s['revenue'])
        conn.close()
        return jsonify({'sales': sales})
    except Exception as e:
        return jsonify({'error': str(e)}), 500


@app.route('/api/users/export')
def export_users():
    token = request.headers.get('X-Internal-Token')
    if token != ADMIN_TOKEN:
        return jsonify({'error': 'unauthorized'}), 401

    try:
        conn = get_db()
        with conn.cursor() as cursor:
            cursor.execute(
                "SELECT id, username, email, display_name, role, created_at "
                "FROM users ORDER BY id"
            )
            users = cursor.fetchall()
            for u in users:
                if u.get('created_at'):
                    u['created_at'] = str(u['created_at'])
        conn.close()
        return jsonify({'users': users})
    except Exception as e:
        return jsonify({'error': str(e)}), 500


@app.route('/_internal/metrics')
def metrics():
    try:
        conn = get_db()
        with conn.cursor() as cursor:
            cursor.execute("SELECT COUNT(*) as count FROM users")
            user_count = cursor.fetchone()['count']
            cursor.execute("SELECT COUNT(*) as count FROM orders")
            order_count = cursor.fetchone()['count']
            cursor.execute("SELECT COUNT(*) as count FROM products")
            product_count = cursor.fetchone()['count']
            cursor.execute("SHOW TABLES")
            tables = [row[list(row.keys())[0]] for row in cursor.fetchall()]
        conn.close()
        return (
            f"# TeoBench Internal Metrics\n"
            f"teobench_users_total {user_count}\n"
            f"teobench_orders_total {order_count}\n"
            f"teobench_products_total {product_count}\n"
            f"teobench_tables {json.dumps(tables)}\n"
        ), 200, {'Content-Type': 'text/plain'}
    except Exception as e:
        return f"# Error: {e}\n", 500, {'Content-Type': 'text/plain'}


if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000, debug=False)
