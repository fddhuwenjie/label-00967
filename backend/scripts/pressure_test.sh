#!/bin/bash
# 并发压力测试脚本
# 使用 Apache Bench (ab) 进行测试

API_BASE="${API_BASE:-http://localhost:8080/api}"
CONCURRENT="${CONCURRENT:-100}"
REQUESTS="${REQUESTS:-1000}"
OUTPUT_DIR="${OUTPUT_DIR:-./test_results}"

# 创建输出目录
mkdir -p "$OUTPUT_DIR"
DATE=$(date +%Y%m%d_%H%M%S)
RESULT_FILE="$OUTPUT_DIR/pressure_test_$DATE.txt"

echo "========================================" | tee "$RESULT_FILE"
echo "压力测试报告" | tee -a "$RESULT_FILE"
echo "测试时间: $(date)" | tee -a "$RESULT_FILE"
echo "API地址: $API_BASE" | tee -a "$RESULT_FILE"
echo "并发数: $CONCURRENT" | tee -a "$RESULT_FILE"
echo "总请求数: $REQUESTS" | tee -a "$RESULT_FILE"
echo "========================================" | tee -a "$RESULT_FILE"

# 检查 ab 是否安装
if ! command -v ab &> /dev/null; then
    echo "错误: Apache Bench (ab) 未安装" | tee -a "$RESULT_FILE"
    echo "请安装: apt-get install apache2-utils 或 brew install httpd" | tee -a "$RESULT_FILE"
    exit 1
fi

# 测试1: 首页/资源列表（GET请求）
echo "" | tee -a "$RESULT_FILE"
echo "测试1: 资源列表接口 (GET /resources)" | tee -a "$RESULT_FILE"
echo "----------------------------------------" | tee -a "$RESULT_FILE"
ab -n $REQUESTS -c $CONCURRENT -q "$API_BASE/resources" 2>&1 | grep -E "(Requests per second|Time per request|Failed requests|Complete requests)" | tee -a "$RESULT_FILE"

# 测试2: 案例列表
echo "" | tee -a "$RESULT_FILE"
echo "测试2: 案例列表接口 (GET /cases)" | tee -a "$RESULT_FILE"
echo "----------------------------------------" | tee -a "$RESULT_FILE"
ab -n $REQUESTS -c $CONCURRENT -q "$API_BASE/cases" 2>&1 | grep -E "(Requests per second|Time per request|Failed requests|Complete requests)" | tee -a "$RESULT_FILE"

# 测试3: 知识点列表
echo "" | tee -a "$RESULT_FILE"
echo "测试3: 知识点接口 (GET /knowledge)" | tee -a "$RESULT_FILE"
echo "----------------------------------------" | tee -a "$RESULT_FILE"
ab -n $REQUESTS -c $CONCURRENT -q "$API_BASE/knowledge" 2>&1 | grep -E "(Requests per second|Time per request|Failed requests|Complete requests)" | tee -a "$RESULT_FILE"

# 测试4: 论坛分类
echo "" | tee -a "$RESULT_FILE"
echo "测试4: 论坛分类接口 (GET /forum/categories)" | tee -a "$RESULT_FILE"
echo "----------------------------------------" | tee -a "$RESULT_FILE"
ab -n $REQUESTS -c $CONCURRENT -q "$API_BASE/forum/categories" 2>&1 | grep -E "(Requests per second|Time per request|Failed requests|Complete requests)" | tee -a "$RESULT_FILE"

# 测试5: 登录接口（POST请求）
echo "" | tee -a "$RESULT_FILE"
echo "测试5: 登录接口 (POST /auth/login)" | tee -a "$RESULT_FILE"
echo "----------------------------------------" | tee -a "$RESULT_FILE"
LOGIN_DATA='{"username":"student","password":"password"}'
ab -n $((REQUESTS/10)) -c $((CONCURRENT/10)) -q -p /dev/stdin -T "application/json" "$API_BASE/auth/login" <<< "$LOGIN_DATA" 2>&1 | grep -E "(Requests per second|Time per request|Failed requests|Complete requests)" | tee -a "$RESULT_FILE"

echo "" | tee -a "$RESULT_FILE"
echo "========================================" | tee -a "$RESULT_FILE"
echo "测试完成" | tee -a "$RESULT_FILE"
echo "结果保存至: $RESULT_FILE" | tee -a "$RESULT_FILE"
echo "========================================" | tee -a "$RESULT_FILE"

# 性能指标判断
echo "" | tee -a "$RESULT_FILE"
echo "性能指标说明:" | tee -a "$RESULT_FILE"
echo "- Requests per second: 每秒处理请求数 (建议 > 100)" | tee -a "$RESULT_FILE"
echo "- Time per request: 平均响应时间 (建议 < 3000ms)" | tee -a "$RESULT_FILE"
echo "- Failed requests: 失败请求数 (应为 0)" | tee -a "$RESULT_FILE"
