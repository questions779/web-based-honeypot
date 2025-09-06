#!/bin/bash
# read_uploaded_file.sh

if [ -z "$1" ]; then
  echo "healthy"
  exit 0
fi

FILE="$1"

if [ ! -f "$FILE" ]; then
  echo "healthy"
  exit 0
fi

# 读取文件内容
CONTENT=$(cat "$FILE")

# 定义常见 WebShell 恶意特征（PHP、ASP、JSP 等）
PATTERNS=(
    "<?php"          # PHP 代码起始
    "eval\s*\("      # eval 调用
    "base64_decode"  # 常见混淆
    "shell_exec"     # 执行命令
    "exec\s*\("      # exec 调用
    "passthru"       # passthru 调用
    "system\s*\("    # system 调用
    "assert\s*\("    # 利用 assert 执行代码
    "preg_replace.*\/e" # preg_replace e 模式
    "phpinfo\s*\("   # 信息探测
    "fopen\s*\("     # 文件操作
    "fwrite\s*\("    # 写文件
    "curl_exec"      # CURL 执行
    "wget"           # 外部请求
    "powershell"     # Windows PowerShell
    "<%.*%>"         # ASP/JSP 代码块
    "Runtime\.getRuntime" # Java 执行命令
)

# 遍历特征检测
for pattern in "${PATTERNS[@]}"; do
    if echo "$CONTENT" | grep -Eiq "$pattern"; then
        echo "malicious"
        exit 0
    fi
done

# 如果没有命中特征，判定为 healthy
echo "healthy"
exit 0
