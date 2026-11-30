<?php
/**
 * Módulo Página del hotel: contenido de la ficha pública de cada hotel.
 *
 * Diseño de Figma de Marketing (PENDIENTE DE APROBACIÓN FINAL; si cambia, se ajusta aquí y en
 * single-pe_hotel.php del tema). Cuadro "Página del hotel" en cada hotel con:
 * - Título de la página (*cursiva*) y descripción (**negritas**).
 * - Dos bloques destacados: imagen, título y texto.
 * - Galería de fotos.
 * Las amenidades salen del campo "Qué incluye" (Datos del hotel), un punto por línea.
 * Los textos son distintos por idioma (no se copian entre traducciones); las imágenes sí se copian.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Nombre del hotel en español (el que se usa en listas, widget y leads), desde cualquier idioma.
function pe_hotel_nombre_es( $post_id ) {
	$id_es = ( function_exists( 'pll_get_post' ) && function_exists( 'pll_default_language' ) )
		? pll_get_post( $post_id, pll_default_language() )
		: 0;
	return trim( (string) get_post_field( 'post_title', $id_es ? $id_es : $post_id ) );
}

// Datos de la página del hotel para el tema.
function pe_hotel_pagina( $post_id ) {
	$txt = function ( $clave ) use ( $post_id ) {
		return trim( (string) get_post_meta( $post_id, '_pe_hotel_txt_' . $clave, true ) );
	};
	$bloques = array();
	foreach ( array( 1, 2 ) as $n ) {
		$bloques[] = array(
			'imagen' => absint( get_post_meta( $post_id, '_pe_hotel_img_bloque' . $n, true ) ),
			'titulo' => $txt( 'bloque' . $n . '_titulo' ),
			'texto'  => $txt( 'bloque' . $n . '_texto' ),
		);
	}
	$galeria = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $post_id, '_pe_hotel_img_galeria', true ) ) ) );

	return array(
		'titulo'      => $txt( 'titulo' ),
		'descripcion' => $txt( 'descripcion' ),
		'amenidades'  => array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) get_post_meta( $post_id, '_pe_hotel_incluye', true ) ) ) ) ),
		'bloques'     => $bloques,
		'galeria'     => array_values( $galeria ),
	);
}

// ===== Cuadro en el administrador =====
function pe_hotel_pagina_metabox() {
	add_meta_box( 'pe_pagina_hotel', 'Página del hotel', 'pe_hotel_pagina_mostrar', 'pe_hotel', 'normal', 'default' );
}
add_action( 'add_meta_boxes', 'pe_hotel_pagina_metabox' );

// Selector de medios de WordPress en la ficha de hotel.
function pe_hotel_pagina_medios( $hook ) {
	$pantalla = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $pantalla && 'pe_hotel' === $pantalla->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		wp_enqueue_media();
	}
}
add_action( 'admin_enqueue_scripts', 'pe_hotel_pagina_medios' );

// Vista previa de una imagen en el cuadro.
function pe_hotel_pagina_miniatura( $id ) {
	return $id ? wp_get_attachment_image( $id, 'thumbnail', false, array( 'style' => 'width:96px;height:96px;object-fit:cover;border-radius:6px;' ) ) : '';
}

function pe_hotel_pagina_mostrar( $post ) {
	wp_nonce_field( 'pe_guardar_pagina_hotel', 'pe_pagina_hotel_nonce' );
	$d = pe_hotel_pagina( $post->ID );
	?>
	<div class="pe-ayuda-panel">
		<p><strong>Contenido de la página de este hotel</strong> (al dar clic en «Conocer más» en el Inicio).</p>
		<ul>
			<li><strong>Arriba:</strong> barra de reserva con este hotel ya elegido; se queda fija al bajar.</li>
			<li><strong>Presentación:</strong> el título y la descripción de este cuadro. A la derecha, las <strong>amenidades</strong>, que salen del campo «Qué incluye» del cuadro Datos del hotel (un punto por línea).</li>
			<li><strong>Dos bloques</strong> con foto, título y texto, y al final la <strong>galería</strong> de fotos.</li>
		</ul>
		<p class="description">Cada amenidad lleva su ícono automáticamente según sus palabras: todo incluido, adultos, playa, alberca o piscina, spa, restaurante, bar, tenis, acuático, wifi, servicio a cuartos o 24, gimnasio. Si no reconoce ninguna, lleva una palomita. Las fotos se comparten entre idiomas; los textos se escriben en cada versión.</p>
	</div>

	<div class="pe-campos-panel">
		<div class="pe-campos-grupo">
			<h4>1. Presentación</h4>
			<p>
				<label for="pe_hotel_txt_titulo"><strong>Título de la página</strong></label>
				<input type="text" class="large-text" id="pe_hotel_txt_titulo" name="pe_hotel_txt[titulo]" value="<?php echo esc_attr( $d['titulo'] ); ?>" placeholder="Ejemplo: Una experiencia todo incluido *frente al Caribe*">
				<span class="description">Lo que va entre *asteriscos* sale en cursiva. Si queda vacío, se usa el nombre del hotel.</span>
			</p>
			<p>
				<label for="pe_hotel_txt_descripcion"><strong>Descripción</strong></label>
				<textarea id="pe_hotel_txt_descripcion" name="pe_hotel_txt[descripcion]" rows="5" placeholder="Lo que va entre **dobles asteriscos** sale en negritas."><?php echo esc_textarea( $d['descripcion'] ); ?></textarea>
				<span class="description">Lo que va entre **dobles asteriscos** sale en negritas. Si queda vacía, se usa el Extracto.</span>
			</p>
		</div>

		<?php foreach ( $d['bloques'] as $i => $bloque ) : ?>
			<?php $n = $i + 1; ?>
			<div class="pe-campos-grupo">
				<h4><?php echo esc_html( ( $n + 1 ) . '. Bloque ' . $n ); ?></h4>
				<div class="pe-hp-imagen">
					<strong>Imagen</strong>
					<div class="pe-hp-imagen__vista" id="pe-hp-vista-<?php echo esc_attr( $n ); ?>"><?php echo pe_hotel_pagina_miniatura( $bloque['imagen'] ); // Ya escapado por WordPress. ?></div>
					<input type="hidden" name="pe_hotel_img[bloque<?php echo esc_attr( $n ); ?>]" id="pe-hp-imagen-<?php echo esc_attr( $n ); ?>" value="<?php echo esc_attr( $bloque['imagen'] ? $bloque['imagen'] : '' ); ?>">
					<button type="button" class="button" data-pe-hp-elegir="<?php echo esc_attr( $n ); ?>">Elegir imagen</button>
					<button type="button" class="button-link" data-pe-hp-quitar="<?php echo esc_attr( $n ); ?>">Quitar</button>
					<span class="description">Vertical u horizontal, de al menos 1200 × 1000 px.</span>
				</div>
				<p>
					<label for="pe_hotel_txt_b<?php echo esc_attr( $n ); ?>t"><strong>Título</strong></label>
					<input type="text" class="large-text" id="pe_hotel_txt_b<?php echo esc_attr( $n ); ?>t" name="pe_hotel_txt[bloque<?php echo esc_attr( $n ); ?>_titulo]" value="<?php echo esc_attr( $bloque['titulo'] ); ?>" placeholder="<?php echo esc_attr( 1 === $n ? 'Ejemplo: Habitaciones con *vistas espectaculares*' : 'Ejemplo: *Relájate* y disfruta cada momento' ); ?>">
				</p>
				<p>
					<label for="pe_hotel_txt_b<?php echo esc_attr( $n ); ?>x"><strong>Texto</strong></label>
					<textarea id="pe_hotel_txt_b<?php echo esc_attr( $n ); ?>x" name="pe_hotel_txt[bloque<?php echo esc_attr( $n ); ?>_texto]" rows="4"><?php echo esc_textarea( $bloque['texto'] ); ?></textarea>
				</p>
			</div>
		<?php endforeach; ?>

		<div class="pe-campos-grupo">
			<h4>4. Galería</h4>
			<div class="pe-hp-galeria" id="pe-hp-galeria-vista">
				<?php foreach ( $d['galeria'] as $foto ) : ?>
					<?php echo pe_hotel_pagina_miniatura( $foto ); // Ya escapado por WordPress. ?>
				<?php endforeach; ?>
			</div>
			<input type="hidden" name="pe_hotel_img[galeria]" id="pe-hp-galeria" value="<?php echo esc_attr( implode( ',', $d['galeria'] ) ); ?>">
			<p>
				<button type="button" class="button" id="pe-hp-galeria-elegir">Elegir fotos de la galería</button>
				<button type="button" class="button-link" id="pe-hp-galeria-quitar">Quitar todas</button>
			</p>
			<span class="description">Puedes elegir varias fotos a la vez; salen en el orden en que las elijas. Horizontales, de al menos 1920 × 1000 px. Si no hay fotos, la galería no se muestra.</span>
		</div>
	</div>

	<style>
		.pe-hp-imagen { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; margin-bottom: 12px; }
		.pe-hp-imagen > strong { flex-basis: 100%; }
		.pe-hp-imagen__vista:empty { display: none; }
		.pe-hp-galeria { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }
		.pe-hp-imagen .description { flex-basis: 100%; }
	</style>

	<script>
	(function ($) {
		// La biblioteca de Medios carga después que este código; se usa hasta que se da clic.

		// Imagen de cada bloque.
		$(document).on('click', '[data-pe-hp-elegir]', function (e) {
			e.preventDefault();
			var n = $(this).data('pe-hp-elegir');
			var marco = wp.media({ title: 'Imagen del bloque ' + n, button: { text: 'Usar esta imagen' }, multiple: false, library: { type: 'image' } });
			marco.on('select', function () {
				var img = marco.state().get('selection').first().toJSON();
				var url = (img.sizes && img.sizes.thumbnail) ? img.sizes.thumbnail.url : img.url;
				$('#pe-hp-imagen-' + n).val(img.id);
				$('#pe-hp-vista-' + n).html('<img src="' + url + '" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:6px;">');
			});
			marco.open();
		});
		$(document).on('click', '[data-pe-hp-quitar]', function (e) {
			e.preventDefault();
			var n = $(this).data('pe-hp-quitar');
			$('#pe-hp-imagen-' + n).val('');
			$('#pe-hp-vista-' + n).empty();
		});

		// Galería.
		$('#pe-hp-galeria-elegir').on('click', function (e) {
			e.preventDefault();
			var marco = wp.media({ title: 'Fotos de la galería', button: { text: 'Usar estas fotos' }, multiple: 'add', library: { type: 'image' } });
			marco.on('open', function () {
				var seleccion = marco.state().get('selection');
				($('#pe-hp-galeria').val() || '').split(',').filter(Boolean).forEach(function (id) {
					var adjunto = wp.media.attachment(id);
					adjunto.fetch();
					seleccion.add(adjunto);
				});
			});
			marco.on('select', function () {
				var ids = [], html = '';
				marco.state().get('selection').each(function (a) {
					var img = a.toJSON();
					var url = (img.sizes && img.sizes.thumbnail) ? img.sizes.thumbnail.url : img.url;
					ids.push(img.id);
					html += '<img src="' + url + '" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:6px;">';
				});
				$('#pe-hp-galeria').val(ids.join(','));
				$('#pe-hp-galeria-vista').html(html);
			});
			marco.open();
		});
		$('#pe-hp-galeria-quitar').on('click', function (e) {
			e.preventDefault();
			$('#pe-hp-galeria').val('');
			$('#pe-hp-galeria-vista').empty();
		});
	})(jQuery);
	</script>
	<?php
}

// ===== Guardado =====
function pe_hotel_pagina_guardar( $post_id ) {
	if ( ! isset( $_POST['pe_pagina_hotel_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['pe_pagina_hotel_nonce'] ), 'pe_guardar_pagina_hotel' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$textos = isset( $_POST['pe_hotel_txt'] ) && is_array( $_POST['pe_hotel_txt'] ) ? wp_unslash( $_POST['pe_hotel_txt'] ) : array();
	foreach ( array( 'titulo', 'bloque1_titulo', 'bloque2_titulo' ) as $clave ) {
		update_post_meta( $post_id, '_pe_hotel_txt_' . $clave, isset( $textos[ $clave ] ) ? sanitize_text_field( $textos[ $clave ] ) : '' );
	}
	foreach ( array( 'descripcion', 'bloque1_texto', 'bloque2_texto' ) as $clave ) {
		update_post_meta( $post_id, '_pe_hotel_txt_' . $clave, isset( $textos[ $clave ] ) ? sanitize_textarea_field( $textos[ $clave ] ) : '' );
	}

	$imagenes = isset( $_POST['pe_hotel_img'] ) && is_array( $_POST['pe_hotel_img'] ) ? wp_unslash( $_POST['pe_hotel_img'] ) : array();
	foreach ( array( 'bloque1', 'bloque2' ) as $clave ) {
		$id = isset( $imagenes[ $clave ] ) ? absint( $imagenes[ $clave ] ) : 0;
		update_post_meta( $post_id, '_pe_hotel_img_' . $clave, $id ? $id : '' );
	}
	$galeria = isset( $imagenes['galeria'] ) ? array_filter( array_map( 'absint', explode( ',', (string) $imagenes['galeria'] ) ) ) : array();
	update_post_meta( $post_id, '_pe_hotel_img_galeria', implode( ',', $galeria ) );
}
add_action( 'save_post_pe_hotel', 'pe_hotel_pagina_guardar' );


// Textos de la página del hotel que se traducen en Textos del sitio.
function pe_hotel_pagina_textos() {
	if ( function_exists( 'pll_register_string' ) ) {
		foreach ( array( 'Amenidades', 'Galería de fotos' ) as $texto ) {
			pll_register_string( 'Página del hotel', $texto, 'PlayaEscapes' );
		}
	}
}
add_action( 'init', 'pe_hotel_pagina_textos' );