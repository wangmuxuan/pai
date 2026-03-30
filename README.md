前端拍照上传后端存储服务 📸
轻量级网页端拍照上传项目，支持前端实时拍照、图片上传至后端存储，可快速部署使用，适配各类网页图片采集、上传场景。
This document is available in multiple languages: 中文 / English / Русский / 日本語

🌐 演示站点

示例域名：https://TB.CD


---
⚙️ 源码配置说明（中文）

- 核心配置修改：需编辑 upload.php 文件，更新其中的域名配置与文件存储相关参数，适配自身部署环境。

- 环境依赖：推荐使用 PHP 7.2.33 版本运行，需提前安装PHP扩展 fileinfo，保障文件类型校验功能正常。

- 图片查看入口：部署完成后，在主域名后拼接 /tp 路径（例：https://TB.CD/tp），即可访问查看已上传的所有图片。

⚙️ Source Code Configuration (English)

- Core Configuration Modification: Edit the upload.php file to update the domain name configuration and file storage related parameters to adapt to your own deployment environment.

- Environment Requirements: It is recommended to use PHP 7.2.33 version. The PHP extension fileinfo must be installed in advance to ensure the normal file type verification function.

- Image Access Entry: After deployment, append the /tp path to the main domain (e.g., https://TB.CD/tp) to access and view all uploaded images.

⚙️ Конфигурация исходного кода (Русский)

- Изменение основной конфигурации: Отредактируйте файл upload.php, обновите в нем конфигурацию домена и параметры хранения файлов, чтобы адаптировать их к вашей среде развертывания.

- Требования к окружению: Рекомендуется использовать версию PHP 7.2.33. Необходимо предварительно установить расширение PHP fileinfo, чтобы обеспечить нормальную работу функции проверки типов файлов.

- Путь для просмотра изображений: После развертывания добавьте путь /tp к основному домену (например, https://TB.CD/tp), чтобы просмотреть все загруженные изображения.

⚙️ ソースコード設定 (日本語)

- コア設定の変更: upload.phpファイルを編集し、ドメイン設定とファイルストレージ関連パラメータを更新し、自身のデプロイ環境に適応させてください。

- 環境要件: PHP 7.2.33バージョンの使用を推奨します。ファイル種別検証機能が正常に動作するように、PHP拡張機能fileinfoを事前にインストールしてください。

- 画像確認入口: デプロイ完了後、メインドメインの後に/tpパスを追加（例：https://me.tg/tp）すると、アップロードされたすべての画像を確認できます。


---
⚠️ 免责声明（中文）

本项目仅用于技术学习、合法测试及正规场景使用，严禁用于任何违法违规、偷拍、非法采集他人隐私、违规上传敏感内容等行为。

使用者需严格遵守所在地区网络安全、个人隐私保护相关法律法规，所有使用行为产生的法律责任、风险均由使用者自行承担，项目开发者不承担任何连带责任。

⚠️ Disclaimer (English)

This project is only for technical learning, legal testing and regular use. It is strictly prohibited to be used for any illegal activities, secret photography, illegal collection of others' privacy, unauthorized uploading of sensitive content, etc.

Users must strictly abide by the laws and regulations related to network security and personal privacy protection in their regions. All legal responsibilities and risks arising from the use shall be borne by the users themselves, and the project developer shall not bear any joint liability.

⚠️ Отказ от ответственности (Русский)

Этот проект предназначен только для технического обучения, законного тестирования и использования в обычных целях. Категорически запрещено использовать его для любых незаконных действий, скрытой съёмки, незаконного сбора личных данных других лиц, незаконной загрузки конфиденциального контента и т.д.

Пользователи должны строго соблюдать законы и правила, касающиеся сетевой безопасности и защиты личной конфиденциальности в своем регионе. Все юридические обязанности и риски, возникающие при использовании, несет сам пользователь, разработчик проекта не несет никакой совместной ответственности.

⚠️ 免責事項 (日本語)

本プロジェクトは技術学習、合法的なテスト及び正当な用途にのみ使用され、違法行為、盗撮、他人のプライバシーの不正収集、機密コンテンツの不正アップロードなどに使用することを固く禁止します。

利用者は所在地域のネットワークセキュリティ、個人情報保護に関する法令を厳守してください。使用により生じたすべての法的責任とリスクは利用者自身が負うものとし、プロジェクト開発者は一切の連帯責任を負いません。


---
📬 联系方式

如有项目相关问题、合作需求可通过邮箱联系：

邮箱：info@lcann.org


---
📄 开源协议

MIT License

Copyright (c) [wangmuxuan]

Permission is hereby granted, free of charge, to any person obtaining a copy

of this software and associated documentation files (the "Software"), to deal

in the Software without restriction, including without limitation the rights

to use, copy, modify, merge, publish, distribute, sublicense, and/or sell

copies of the Software, and to permit persons to whom the Software is

furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all

copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR

IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,

FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE

AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER

LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,

OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE

SOFTWARE.
