<!-- 文件说明：AqTide 0.1.13 × AqTideEC。 -->
# AqTide 0.1.13 × AqTideEC

## 边界

AEC 是独立扩展中心，AqTide 是客户端。AqTide 正常运行不能依赖 AEC 在线。

```text
AqTideEC
  └─ Catalog / Update / Package / Ed25519
          ↓ HTTPS
AqTide StoreClient
          ↓
PackageInstaller
  ├─ 同源下载限制
  ├─ SHA-256
  ├─ Key ID Pinning
  ├─ Ed25519
  ├─ ZIP 安全扫描
  └─ extensions/plugins|themes
```

0.1.13 不做覆盖式更新和后台市场 UI。先冻结协议与安装安全边界，再在后续版本接后台 UI、升级事务、回滚和多应用源。
