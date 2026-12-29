USE `bluecodeba_web`;
SET NAMES utf8mb4;

-- Modules for RBAC
INSERT IGNORE INTO `modules` (`id`, `slug`, `name`, `description`, `sort_order`) VALUES
(1, 'dashboard', 'Dashboard & Métricas', 'Panel principal con KPIs de ventas, tráfico, clicks y pasarelas', 1),
(2, 'products', 'Productos & Catálogo', 'CRUD autoajustable de productos, precios y demos', 2),
(3, 'orders', 'Ventas & Pasarelas', 'Control de pedidos, Mercado Pago, Naranja X y comisiones', 3),
(4, 'demos', 'Demos & Trials (15 días)', 'Licencias de prueba emitidas, descargas y expiración', 4),
(5, 'custom_requests', 'Desarrollos a Medida', 'Pedidos personalizados, mensajería y estados', 5),
(6, 'clients', 'Nuestros Clientes', 'CRUD de casos de éxito y clientes institucionales', 6),
(7, 'about', 'Sección Nosotros', 'CRUD de contenido institucional y valores', 7),
(8, 'users', 'Usuarios & Permisos', 'Creación de usuarios y matriz granular por módulo', 8),
(9, 'seo', 'SEO & Posicionamiento', 'Meta tags, Schema.org, SEO Position y auditoría', 9),
(10, 'watchdog', 'WatchDog & Seguridad', 'Monitoreo de intrusiones, IPs bloqueadas y logs forenses', 10);

-- 10 Initial Products (including BC-BAR .exe and Web Demo products)
INSERT IGNORE INTO `products` (`sku`, `name`, `slug`, `category`, `short_description`, `description`, `tech_stack`, `version`, `price_ars`, `price_usd`, `demo_type`, `demo_target`, `demo_days`, `is_featured`, `is_active`) VALUES
('BC-BAR-01', 'BC-BAR Gestión Gastronómica', 'bc-bar-gestion-gastronomica', 'Escritorio (.EXE)', 'Sistema integral para bares, cervecerías y restaurantes con control de mesas, comandas, stock y facturación.', 'BC-BAR es la solución desktop de alto rendimiento para el rubro gastronómico. Incluye mapa de mesas en tiempo real, comandas a cocina/barra, control de insumos por receta, arqueo de caja blindado y reportes gerenciales. Instalador nativo para Windows con licencia Trial de 15 días.', 'C# / .NET / SQL Server / Crystal Reports', '3.4.0', 185000.00, 180.00, 'exe', 'BC-BAR_Setup_Trial_v3.4.exe', 15, 1, 1),
('BC-WEB-02', 'BlueCommerce Pro (Web Demo)', 'bluecommerce-pro-web', 'Plataforma Web', 'E-commerce Full Stack de alta conversión con carrito inteligente, pasarelas locales y panel analítico.', 'Plataforma de comercio electrónico lista para desplegar con arquitectura MVC, optimización SEO avanzada, integración con Mercado Pago y gestión de inventario en tiempo real. Probá la demo web interactiva durante 15 días.', 'HTML5, Tailwind CSS, JS ES2024, PHP 8.4, MySQL', '2.1.0', 290000.00, 280.00, 'web', '/demo-preview/bluecommerce-pro', 15, 1, 1),
('BC-MED-03', 'BioZ Analyzer Suite', 'bioz-analyzer-suite', 'Biomedicina & Lab', 'Software científico para adquisición, procesamiento y análisis de datos de bioimpedancia eléctrica.', 'Desarrollado bajo estándares de precisión electrónica y biomédica. Permite lectura en tiempo real de parámetros bioeléctricos, curvas de impedancia, exportación científica y trazabilidad de pacientes.', 'Python / C++ / Qt / SQLite', '1.8.2', 420000.00, 410.00, 'exe', 'BioZ_Analyzer_Trial_v1.8.exe', 15, 1, 1),
('BC-EDU-04', 'EduCongress Portal (Web Demo)', 'educongress-portal-web', 'Institucional Web', 'Sistema web institucional para congresos, eventos académicos, acreditaciones y ponencias.', 'Arquitectura probada en eventos gubernamentales y educativos masivos. Gestión de inscriptos, cronogramas dinámicos, generación de certificados con QR y panel de prensa.', 'PHP 8+, JS, Tailwind CSS, MySQL', '2.0.0', 340000.00, 330.00, 'web', '/demo-preview/educongress', 15, 1, 1),
('BC-HR-05', 'Impulso Talent ATS (Web Demo)', 'impulso-talent-ats', 'RRHH & Gestión', 'Plataforma de reclutamiento, selección de personal, evaluaciones psicotécnicas y pipeline de candidatos.', 'Diseñado para consultoras de RRHH y departamentos de talento. Centraliza CVs, entrevistas, scoring por competencias y comunicación automatizada con postulantes.', 'PHP 8+, Alpine.js, MySQL, REST API', '1.5.0', 260000.00, 250.00, 'web', '/demo-preview/impulso-ats', 15, 0, 1),
('BC-POS-06', 'BC-Retail Punto de Venta', 'bc-retail-punto-de-venta', 'Escritorio (.EXE)', 'POS ultrarrápido con lector de códigos de barra, control de sucursales y listas de precios múltiples.', 'Ideal para comercios minoristas y mayoristas. Funciona offline con sincronización automática a la nube y emisión de comprobantes.', '.NET / SQLite / Sync Engine', '2.6.1', 155000.00, 150.00, 'exe', 'BC-Retail_Trial_v2.6.exe', 15, 0, 1),
('BC-CLIN-07', 'MedCore Turnos & HCE (Web Demo)', 'medcore-turnos-hce', 'Salud & Clínicas', 'Historia clínica electrónica y turnero inteligente con recordatorios automáticos para consultorios.', 'Gestioná agendas médicas, historias clínicas cifradas, recetas digitales y liquidación de obras sociales desde cualquier dispositivo.', 'PHP 8.4, Tailwind, MySQL, Encryption AES-256', '1.9.0', 310000.00, 300.00, 'web', '/demo-preview/medcore', 15, 0, 1),
('BC-LOG-08', 'TrackFleet Logística', 'trackfleet-logistica', 'Escritorio / Web', 'Control de flotas, hojas de ruta, mantenimiento preventivo y consumo de combustible.', 'Optimiza costos operativos de transporte con alertas de vencimientos, VTV, seguros y rendimiento por unidad.', 'JS / PHP / MySQL / Leaflet Maps', '1.4.0', 275000.00, 265.00, 'zip', 'TrackFleet_Demo_v1.4.zip', 15, 0, 1),
('BC-SEC-09', 'BlueVault WatchDog Pro', 'bluevault-watchdog-pro', 'Ciberseguridad', 'Módulo WAF & WatchDog para aplicaciones PHP/Apache con detección de intrusiones y bloqueo automático.', 'Protege tus sistemas web contra SQLi, XSS, fuerza bruta y bots maliciosos con panel forense y alertas en tiempo real.', 'PHP 8+, GeoIP, HMAC Security', '1.2.0', 195000.00, 190.00, 'zip', 'BlueVault_WatchDog_v1.2.zip', 15, 0, 1),
('BC-API-10', 'BC-PayGateway Connector', 'bc-paygateway-connector', 'Integraciones', 'Conector unificado de pagos digitales (Mercado Pago, Naranja X, Transferencias) con cálculo de comisiones.', 'SDK y microservicio listo para integrar cobros en sistemas web y desktop con conciliación automática y webhooks firmados.', 'PHP 8+, REST JSON, Webhooks HMAC', '1.0.5', 145000.00, 140.00, 'zip', 'BC-PayGateway_SDK_v1.0.5.zip', 15, 0, 1);

-- Nuestros Clientes
INSERT IGNORE INTO `clients` (`id`, `name`, `sector`, `location`, `project_name`, `description`, `website_url`, `badge_text`, `sort_order`, `is_active`) VALUES
(1, 'LEAB — Laboratorio de Electrónica Aplicada y Biomedicina (IDEI)', 'Investigación & Biomedicina', 'Tierra del Fuego, Argentina', 'Software BioZ (Bioimpedancia)', 'Desarrollo de software científico de alta precisión para adquisición y análisis de bioimpedancia eléctrica aplicado a investigación biomédica.', NULL, 'Biomedicina', 1, 1),
(2, 'Congreso ETS 2026 — Ministerio de Educación GCBA', 'Sector Público & Educación', 'Ciudad Autónoma de Buenos Aires', 'Sistema Web Institucional Congreso ETS 2026', 'Arquitectura y desarrollo del portal web institucional oficial para el Congreso de Educación Técnica Superior 2026.', 'https://congresoets.bue.edu.ar/', 'Gobierno / Educación', 2, 1),
(3, 'Consultora de RRHH Impulso', 'Recursos Humanos & Empresas', 'San Miguel de Tucumán, Argentina', 'Plataforma Digital & Gestión de Talento', 'Soluciones de software a medida para optimización de procesos de selección, evaluación y gestión integral de capital humano.', NULL, 'RRHH', 3, 1);

-- About Section (Editable CRUD)
INSERT IGNORE INTO `about_sections` (`section_key`, `title`, `subtitle`, `content`, `highlights_json`, `is_active`) VALUES
('main_about', 'Ingeniería de Software Full Stack con Rigor Académico y Visión Empresarial', 'Desarrolladores Full Stack · Arquitectura Escalable · Seguridad by Design',
'En Blue Code BA transformamos desafíos complejos en software de alta precisión. Somos un equipo de Desarrolladores Full Stack con sólida formación académica y trayectoria profesional comprobada en el diseño, arquitectura y despliegue de sistemas críticos.\n\nNo improvisamos código: aplicamos ingeniería de software rigurosa, estándares internacionales de ciberseguridad y arquitecturas escalables de extremo a extremo —desde interfaces modernas de alto impacto hasta motores backend robustos y bases de datos optimizadas.\n\nYa sea mediante nuestros productos listos para implementar o a través de desarrollos 100% a medida, acompañamos a personas, instituciones y empresas con soluciones confiables, mantenibles y pensadas para crecer.',
'["Formación Académica & Profesional Sólida","Arquitectura Full Stack de Extremo a Extremo","Ciberseguridad Activa & WatchDog Integrado","Soporte Directo y Evolución Continua"]', 1);

-- Social Links
INSERT IGNORE INTO `social_links` (`platform`, `label`, `url`, `sort_order`, `is_active`) VALUES
('instagram', 'Instagram', 'https://www.instagram.com/bluecodeba', 1, 1),
('facebook', 'Facebook', 'https://www.facebook.com/bluecodeba', 2, 1),
('tiktok', 'TikTok', 'https://www.tiktok.com/@bluecodeba', 3, 1),
('youtube', 'YouTube', 'https://www.youtube.com/@bluecodeba', 4, 1),
('linkedin', 'LinkedIn', 'https://www.linkedin.com/company/bluecodeba', 5, 1),
('github', 'GitHub', 'https://github.com/luisojeda2025', 6, 1);

-- SEO Metadata
INSERT IGNORE INTO `seo_metadata` (`page_slug`, `meta_title`, `meta_description`, `meta_keywords`, `focus_keyword`, `canonical_url`, `schema_type`, `target_position`, `current_position`, `seo_score`) VALUES
('/', 'Blue Code BA | Desarrollo de Software Full Stack, Sistemas y Soluciones a Medida', 'Blue Code BA: Desarrolladores Full Stack profesionales. Descargá demos trial de 15 días (BC-BAR, BioZ, sistemas web), comprá licencias o solicitá tu desarrollo a medida.', 'desarrollo de software, full stack argentina, blue code ba, bc-bar, sistemas a medida, software empresarial', 'desarrollo de software full stack', 'https://bluecodeba.com/', 'Organization', 1, 3, 94),
('/productos', 'Catálogo de Software y Demos Trial 15 Días | Blue Code BA', 'Explorá nuestros productos de software de escritorio (.exe) y web. Descargá tu demo con validez de 15 días o adquirí tu licencia con Mercado Pago y Naranja X.', 'software argentina, descargar demo 15 dias, bc-bar exe, sistemas web', 'catalogo software argentina', 'https://bluecodeba.com/productos', 'SoftwareApplication', 1, 4, 91),
('/desarrollos', 'Desarrollos de Software Personalizados a Medida | Blue Code BA', 'Creamos software 100% a medida para empresas, instituciones y emprendedores. Solicitá tu presupuesto técnico con seguimiento en tiempo real.', 'software a medida, desarrollo web personalizado, sistemas empresariales', 'desarrollo de software a medida', 'https://bluecodeba.com/desarrollos', 'Service', 1, 5, 89),
('/nosotros', 'Sobre Nosotros | Desarrolladores Full Stack — Blue Code BA', 'Conocé al equipo de Blue Code BA: desarrolladores Full Stack con sólida formación académica y experiencia en sistemas biomédicos, gubernamentales y empresariales.', 'blue code ba nosotros, desarrolladores full stack, ingenieria de software', 'desarrolladores full stack', 'https://bluecodeba.com/nosotros', 'AboutPage', 1, 4, 90);

-- System Settings
INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('app_version', 'v1.0.11'),
('copyright_year', '2027'),
('company_name', 'BlueCodeBA'),
('mp_commission_percent', '4.83'),
('naranjax_alias', 'BLUECODEBA.NX'),
('naranjax_api_status', 'manual_or_b2b'),
('watchdog_enabled', '1'),
('splash_duration_ms', '3000');
