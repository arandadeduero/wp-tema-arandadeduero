<?php
defined( 'ABSPATH' ) || exit;

/**
 * «Trámites por situaciones»: the procedures of the town hall grouped by what the visitor is going through («me empadrono»,
 * «voy a hacer obras»…), instead of by department.
 *
 * Nothing new is built: it brings together the procedures of the lists below and the services of the electronic office from inc/services.php and inc/search.php. Only permanent procedures are
 * listed: the yearly calls for grants change their address every year and stay in the full list.
 *
 * @package Aranda_de_Duero
 */

/**
 * Address of a procedure in the catalogue of the electronic office.
 *
 * @param string $id Number of the procedure (DETALLE).
 * @return string
 */
function aranda_de_duero_sede_procedure_url( $id ) {
	return aranda_de_duero_sede_url( '/sta/CarpetaPublic/doEvent?APP_CODE=STA&PAGE_CODE=CATALOGO&DETALLE=' . $id );
}

/**
 * The permanent procedures: slug of its old sheet, title, description, synonyms and where it is: its number in the electronic office or
 * the path of a service of this site. The cards lead there and so does the old address `/tramite/<slug>/`.
 *
 * @return array<string, array<int, string>>
 */
function aranda_de_duero_procedure_rows() {
	return array(
		'padron'       => array( 'informacion-de-documentacion-requerida-para-altas-cambio-de-domicilio-renovacion-confirmacion-en-padron-de-habitantes', __( 'Altas y cambios en el padrón', 'aranda-de-duero' ), __( 'Alta, cambio de domicilio, renovación y documentos necesarios.', 'aranda-de-duero' ), 'padron empadronamiento empadronarme alta baja cambio domicilio renovacion confirmacion mudanza', '/servicios/padron-municipal/' ),
		'veladores'    => array( 'solicitud-de-autorizacion-renovacion-para-la-instalacion-de-veladores-en-la-via-publica-y-o-licencia-de-obra-de-cerramiento-de-terraza-con-construccion-ligera', __( 'Veladores y terrazas', 'aranda-de-duero' ), __( 'Pide o renueva la autorización, o cierra la terraza.', 'aranda-de-duero' ), 'velador veladores terraza terrazas bar hosteleria cerramiento licencia obra', '/servicios/veladores-y-terrazas/' ),
		'ite'          => array( 'solicitud-para-el-acceso-al-registro-municipal-de-i-t-e', __( 'Inspección técnica de edificios (ITE)', 'aranda-de-duero' ), __( 'Presenta la inspección de tu edificio.', 'aranda-de-duero' ), 'ite inspeccion tecnica edificios registro municipal', '6269004131923185699500' ),
		'via-publica'  => array( 'solicitud-de-ocupacion-de-via-publica', __( 'Ocupación de la vía pública por obras', 'aranda-de-duero' ), __( 'Contenedores, andamios, vallas o materiales.', 'aranda-de-duero' ), 'ocupacion via publica calle vallas contenedor andamio tasa terrenos materiales construccion obra corte cortar trafico mudanza', '/servicios/ocupacion-de-la-via-publica/' ),
		'ambiental'    => array( 'modelo-comunicacion-ambiental-antes-inicio-actividad-inocua', __( 'Comunicación ambiental', 'aranda-de-duero' ), __( 'Para abrir una actividad que no necesita licencia ambiental.', 'aranda-de-duero' ), 'ambiental actividad inocua negocio local abrir apertura comunicacion', '6269004131923192799500' ),
		'inicio-lic'   => array( 'comunicacion-de-inicio-de-actividad-sometida-a-licencia-ambiental', __( 'Inicio de actividad', 'aranda-de-duero' ), __( 'Avisa antes de abrir, si ya tienes la licencia ambiental.', 'aranda-de-duero' ), 'ambiental actividad licencia inicio abrir apertura negocio local', '6269004131923190899500' ),
		'licencia-amb' => array( 'solicitud-de-licencia-ambiental', __( 'Licencia ambiental', 'aranda-de-duero' ), __( 'Para actividades que pueden causar molestias o riesgos.', 'aranda-de-duero' ), 'licencia ambiental actividad negocio local abrir apertura', '6269004131923188599500' ),
		'parcelacion'  => array( 'solicitud-de-parcelacion-o-segregacion', __( 'Parcelación o segregación', 'aranda-de-duero' ), __( 'Licencia para dividir una finca.', 'aranda-de-duero' ), 'parcelacion segregacion parcela finca terreno', '6269004131923165999500' ),
		'derribo'      => array( 'solicitud-de-derribo', __( 'Derribo', 'aranda-de-duero' ), __( 'Licencia para demoler una construcción.', 'aranda-de-duero' ), 'derribo demolicion demoler edificio', '6269004131923152899500' ),
		'primera-ocup' => array( 'solicitud-de-primera-ocupacion', __( 'Primera ocupación', 'aranda-de-duero' ), __( 'Declaración responsable al terminar la obra.', 'aranda-de-duero' ), 'primera ocupacion vivienda habitabilidad obra nueva', '6269004138474046105225' ),
		'obra-mayor'   => array( 'solicitud-de-obra-mayor', __( 'Obra mayor', 'aranda-de-duero' ), __( 'Licencia para construir, ampliar o hacer una reforma integral.', 'aranda-de-duero' ), 'obra obras mayor licencia construir reforma edificar construccion', '6269004131923150599500' ),
		'matrimonio'   => array( 'solicitud-para-contraer-matrimonio-civil', __( 'Matrimonio civil', 'aranda-de-duero' ), __( 'Solicita casarte en el Ayuntamiento.', 'aranda-de-duero' ), 'matrimonio civil boda bodas contraer', '6269004131922831999500' ),
		'catastro'     => array( 'punto-de-informacion-catastral', __( 'Punto de información catastral', 'aranda-de-duero' ), __( 'Consultas y certificados del Catastro.', 'aranda-de-duero' ), 'catastro catastral informacion punto parcela referencia pic valor certificado', '/servicios/punto-de-informacion-catastral/' ),
		'plusvalia'    => array( 'impuesto-plus-valias', __( 'Plusvalía: declaración', 'aranda-de-duero' ), __( 'Si vendes, donas o heredas un inmueble urbano.', 'aranda-de-duero' ), 'plusvalia plusvalias incremento valor terrenos impuesto venta herencia', '6269004152662353505225' ),
		'ibi'          => array( 'impuesto-sobre-bienes-inmuebles-i-b-i', __( 'Impuesto sobre bienes inmuebles (IBI)', 'aranda-de-duero' ), __( 'Pago, bonificaciones y domiciliación.', 'aranda-de-duero' ), 'ibi bienes inmuebles impuesto vivienda contribucion recibo domiciliar domiciliacion', '/servicios/impuesto-sobre-bienes-inmuebles-ibi/' ),
		'ivtm'         => array( 'impuesto-sobre-vehiculos-de-traccion-mecanica', __( 'Impuesto de vehículos', 'aranda-de-duero' ), __( 'Exenciones, bonificaciones, cambio de domicilio y bajas.', 'aranda-de-duero' ), 'ivtm vehiculos traccion mecanica impuesto coche circulacion domiciliar domiciliacion', '/servicios/impuesto-de-vehiculos/' ),
	);
}

/**
 * Where a procedure is: a service of this site or the electronic office.
 *
 * @param array<int, string> $row One of aranda_de_duero_procedure_rows().
 * @return string
 */
function aranda_de_duero_procedure_url( $row ) {
	return str_starts_with( $row[4], '/' ) ? home_url( $row[4] ) : aranda_de_duero_sede_procedure_url( $row[4] );
}

/**
 * Where an old address of the «Trámites» (content type and its categories, withdrawn 2026-12-31) must lead: the place of that procedure
 * now or, for the index, the categories and any other sheet, the catalogue of the electronic office. '' when it is not one of those.
 *
 * @param string $path Path of the request, with or without slashes.
 * @return string
 */
function aranda_de_duero_moved_procedure_redirect_target( $path ) {
	$path = trim( (string) $path, '/' );
	foreach ( aranda_de_duero_procedure_rows() as $row ) {
		if ( 'tramite/' . $row[0] === $path ) {
			return aranda_de_duero_procedure_url( $row );
		}
	}

	return 1 === preg_match( '#^(categoria_)?tramite(/|$)#', $path ) ? aranda_de_duero_catalog_url() : '';
}

/**
 * The permanent procedures as cards: those with their own page in this site and those that live in the electronic office.
 *
 * @return array<string, array{title: string, text: string, url: string, new_tab: bool, keywords: string}>
 */
function aranda_de_duero_portal_procedures() {
	$procedures = array();
	foreach ( aranda_de_duero_procedure_rows() as $key => $row ) {
		$procedures[ $key ] = array(
			'title'    => $row[1],
			'text'     => $row[2],
			'url'      => aranda_de_duero_procedure_url( $row ),
			'new_tab'  => ! str_starts_with( $row[4], '/' ),
			'keywords' => $row[3],
		);
	}

	return $procedures;
}

/**
 * Where «Trámites por situaciones» is: the page with that slug when it exists and is published, '' until then.
 *
 * @return string
 */
function aranda_de_duero_situations_url() {
	return aranda_de_duero_page_url( 'tramites-por-situaciones' );
}

/**
 * A service or procedure by its exact title, searching the shortcuts, the payment services, the office pages and the procedures.
 *
 * @param string $title Title.
 * @return array{title: string, text: string, url: string, new_tab: bool}|null
 */
function aranda_de_duero_service_by_title( $title ) {
	$candidates = array_merge( aranda_de_duero_quick_access(), aranda_de_duero_service_directory(), array_values( aranda_de_duero_portal_procedures() ) );
	foreach ( aranda_de_duero_payment_services() as $group ) {
		$candidates = array_merge( $candidates, $group['items'] );
	}

	foreach ( $candidates as $candidate ) {
		if ( $candidate['title'] === $title ) {
			return array(
				'title'   => $candidate['title'],
				'text'    => $candidate['text'],
				'url'     => $candidate['url'],
				'new_tab' => $candidate['new_tab'],
			);
		}
	}

	return null;
}

/**
 * The situations of the page, each with the services and procedures that help in it.
 *
 * @return array<int, array{title: string, items: array<int, array{title: string, text: string, url: string, new_tab: bool}>}>
 */
function aranda_de_duero_situations() {
	$procedures = aranda_de_duero_portal_procedures();

	$groups = array(
		array(
			'title' => __( 'Me empadrono o cambio de domicilio', 'aranda-de-duero' ),
			'items' => array( $procedures['padron'], 'Certificado de padrón', 'Cita previa', 'Documentos habitualmente solicitados' ),
		),
		array(
			'title' => __( 'Me caso', 'aranda-de-duero' ),
			'items' => array( $procedures['matrimonio'], 'Cita previa' ),
		),
		array(
			'title' => __( 'Quiero abrir o tengo un negocio', 'aranda-de-duero' ),
			'items' => array( $procedures['ambiental'], $procedures['licencia-amb'], $procedures['inicio-lic'], $procedures['veladores'], $procedures['via-publica'], 'Ayudas y subvenciones' ),
		),
		array(
			'title' => __( 'Voy a hacer obras o construir', 'aranda-de-duero' ),
			'items' => array( $procedures['obra-mayor'], $procedures['derribo'], $procedures['parcelacion'], $procedures['primera-ocup'], $procedures['via-publica'], $procedures['catastro'], $procedures['ite'] ),
		),
		array(
			'title' => __( 'Pago mis impuestos y tasas', 'aranda-de-duero' ),
			'items' => array( $procedures['ibi'], $procedures['ivtm'], $procedures['plusvalia'], 'Pagos y recibos', 'Calendario fiscal', 'Ordenanzas fiscales y municipales' ),
		),
		array(
			'title' => __( 'Busco empleo o ayudas', 'aranda-de-duero' ),
			'items' => array( 'Empleo público', 'Ayudas y subvenciones' ),
		),
		array(
			'title' => __( 'Quiero presentar un documento o una queja', 'aranda-de-duero' ),
			'items' => array( 'Documentación para un expediente en trámite', 'Oficinas de asistencia en materia de registro', 'Validación de documentos', 'Quejas y sugerencias', 'Notificaciones electrónicas' ),
		),
	);

	// Entries given by title are looked up; one that no longer exists is left out instead of breaking the page.
	foreach ( $groups as $index => $group ) {
		$items = array();
		foreach ( $group['items'] as $item ) {
			$resolved = is_array( $item ) ? $item : aranda_de_duero_service_by_title( $item );
			if ( null !== $resolved ) {
				$items[] = array(
					'title'   => $resolved['title'],
					'text'    => $resolved['text'],
					'url'     => $resolved['url'],
					'new_tab' => $resolved['new_tab'],
				);
			}
		}
		$groups[ $index ]['items'] = $items;
	}

	/**
	 * Filters the situations shown in «Trámites por situaciones».
	 *
	 * @param array $groups Groups, each with a `title` and its `items`.
	 */
	return apply_filters( 'aranda_de_duero_situations', $groups );
}

/**
 * The full catalogue, shown at the end of the page for whoever does not find their situation.
 *
 * @return array<int, array{title: string, text: string, url: string, new_tab: bool}>
 */
function aranda_de_duero_more_procedures() {
	return array(
		array(
			'title'   => __( 'Catálogo de trámites de la sede', 'aranda-de-duero' ),
			'text'    => __( 'El catálogo completo, organizado por materias, en la sede electrónica.', 'aranda-de-duero' ),
			'url'     => aranda_de_duero_catalog_url(),
			'new_tab' => true,
		),
	);
}
