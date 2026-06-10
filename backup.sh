#!/bin/bash
DATE=$(date +%Y-%m-%d)
DEST="/path/to/backup/$DATE"
SOURCE_PROJECT="/path/to/my-tugas"

# 1 & 2. Backup Source Code & Uploads
zip -r $DEST/source_code.zip $SOURCE_PROJECT --exclude=*/node_modules/*
zip -r $DEST/uploads.zip $SOURCE_PROJECT/uploads/

# 3. Backup Database
mysqldump -u [username] -p[password] nama_db_mytugas > $DEST/database.sql

# 6. Menyimpan di lokasi berbeda (contoh: rsync ke remote server/cloud)
rsync -avz $DEST/ user@remote-server:/backup/remote/