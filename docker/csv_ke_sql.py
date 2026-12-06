"""
Konversi CSV hasil notebook (Eksplorasi_Data/Covid19.ipynb) menjadi file SQL
inisialisasi database untuk Docker Compose (dan bisa juga di-import di phpMyAdmin/XAMPP).

    python docker/csv_ke_sql.py <folder_csv> database/

Menghasilkan:
    database/01_covid19_recap.sql    dari covid19_recap.csv
    database/02_covid19_cluster.sql  dari covid19_cluster.csv

Container MariaDB menjalankan semua file *.sql di database/ (urut abjad) saat volume
database masih kosong. Tipe kolom ditebak dari isi CSV: bilangan bulat -> INT/BIGINT,
desimal -> DOUBLE, selain itu -> VARCHAR. Sel kosong menjadi NULL.
Hanya memakai pustaka standar Python 3.
"""
import csv
import os
import sys
from datetime import date

INT_MAX = 2_147_483_647
BATCH = 250


def is_int(text):
    try:
        int(text)
        return True
    except ValueError:
        return False


def is_float(text):
    try:
        float(text)
        return text.lower() not in ('nan', 'inf', '-inf', 'infinity', '-infinity')
    except ValueError:
        return False


def column_type(values):
    filled = [v for v in values if v != '']
    if filled and all(is_int(v) for v in filled):
        biggest = max(abs(int(v)) for v in filled)
        return 'BIGINT' if biggest > INT_MAX else 'INT'
    if filled and all(is_float(v) for v in filled):
        return 'DOUBLE'
    longest = max((len(v) for v in filled), default=1)
    size = max(16, ((longest + 15) // 16) * 16)       # dibulatkan ke kelipatan 16
    return f'VARCHAR({size})'


def sql_value(text, ctype):
    if text == '':
        return 'NULL'
    if ctype in ('INT', 'BIGINT'):
        return str(int(text))
    if ctype == 'DOUBLE':
        return repr(float(text))
    return "'" + text.replace('\\', '\\\\').replace("'", "''") + "'"


def convert(csv_path, table, out_path):
    with open(csv_path, newline='', encoding='utf-8') as f:
        rows = list(csv.reader(f))
    header, data = rows[0], rows[1:]
    # Kolom pertama tanpa nama = index pandas -> jadikan kolom id
    columns = ['id' if (i == 0 and name == '') else name for i, name in enumerate(header)]
    types = [column_type([r[i] for r in data]) for i in range(len(columns))]

    out = [
        f'-- Tabel {table} — dibuat dari {os.path.basename(csv_path)} oleh docker/csv_ke_sql.py',
        f'-- Tanggal pembuatan: {date.today().isoformat()} · {len(data)} baris',
        'SET NAMES utf8mb4;',
        '',
        f'DROP TABLE IF EXISTS `{table}`;',
        f'CREATE TABLE `{table}` (',
    ]
    defs = []
    for name, ctype in zip(columns, types):
        null = 'NOT NULL' if name == 'id' else 'NULL'
        defs.append(f'  `{name}` {ctype} {null}')
    if 'id' in columns:
        defs.append('  PRIMARY KEY (`id`)')
    out.append(',\n'.join(defs))
    out.append(') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;')
    out.append('')

    col_list = ', '.join(f'`{c}`' for c in columns)
    for start in range(0, len(data), BATCH):
        chunk = data[start:start + BATCH]
        out.append(f'INSERT INTO `{table}` ({col_list}) VALUES')
        out.append(',\n'.join(
            '  (' + ', '.join(sql_value(v, t) for v, t in zip(r, types)) + ')' for r in chunk
        ) + ';')
    out.append('')

    with open(out_path, 'w', encoding='utf-8', newline='\n') as f:
        f.write('\n'.join(out))
    print(f'{table}: {len(data)} baris, {len(columns)} kolom -> {out_path}')


if __name__ == '__main__':
    if len(sys.argv) != 3:
        sys.exit('Pemakaian: python docker/csv_ke_sql.py <folder_csv> <folder_output>')
    src, dst = sys.argv[1], sys.argv[2]
    convert(os.path.join(src, 'covid19_recap.csv'), 'covid19_recap',
            os.path.join(dst, '01_covid19_recap.sql'))
    convert(os.path.join(src, 'covid19_cluster.csv'), 'covid19_cluster',
            os.path.join(dst, '02_covid19_cluster.sql'))
