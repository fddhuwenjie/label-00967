#!/bin/bash
# 数据库每日自动备份脚本
# 保留30天备份

# 配置
DB_HOST="${DB_HOST:-localhost}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-}"
DB_NAME="${DB_NAME:-course_platform}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/course_platform}"
RETENTION_DAYS=30

# 创建备份目录
mkdir -p "$BACKUP_DIR"

# 生成备份文件名
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_FILE="$BACKUP_DIR/${DB_NAME}_${DATE}.sql.gz"

# 执行备份
echo "[$(date)] 开始备份数据库 $DB_NAME..."

if [ -n "$DB_PASS" ]; then
    mysqldump -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" | gzip > "$BACKUP_FILE"
else
    mysqldump -h "$DB_HOST" -u "$DB_USER" "$DB_NAME" | gzip > "$BACKUP_FILE"
fi

if [ $? -eq 0 ]; then
    echo "[$(date)] 备份成功: $BACKUP_FILE"
    echo "[$(date)] 文件大小: $(du -h "$BACKUP_FILE" | cut -f1)"
else
    echo "[$(date)] 备份失败!"
    exit 1
fi

# 清理过期备份
echo "[$(date)] 清理 $RETENTION_DAYS 天前的备份..."
find "$BACKUP_DIR" -name "${DB_NAME}_*.sql.gz" -mtime +$RETENTION_DAYS -delete

# 显示当前备份列表
echo "[$(date)] 当前备份文件:"
ls -lh "$BACKUP_DIR"/${DB_NAME}_*.sql.gz 2>/dev/null | tail -10

echo "[$(date)] 备份完成"
