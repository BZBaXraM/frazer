$(document).ready(function(){
	$('.page-block3__name').on('click', function(){
		$('.page-block3__name').removeClass('active');
		$(this).addClass('active');
		var dataName = $(this).attr('data-name');
		$('.page-block3__content').hide();
		$(this).parents('.page-block3').find('.page-block3__content[data-content="' + dataName + '"]').show();
	});
	$('.sidebar-toogler').on('click', function(){
		$('.sidebar').show();
		$('.scrolled-menu').hide();
		$('.sidebar-toogler').hide();
	});
	$('.sidebar-close').on('click', function(){
		$('.sidebar').hide();
		$('.scrolled-menu').show();
		$('.sidebar-toogler').show();
	});
	$('.sidebar-down').on('click', function(){
		$(this).siblings('ul').slideToggle();
		$(this).toggleClass('sidebar-down-opened')
	});
	if ($(window).width() > 992) {
		$('.scrolled-menu').on('click', function(){
			$('.header-scrolled').show();
			$('.header').addClass('header-scrolled-opened');
		});
		$('.header-close').on('click', function(){
			$('.header-scrolled').hide();
			$('.header').removeClass('header-scrolled-opened');
		});
	}
	if ($(window).width() < 992) {
		$('.scrolled-menu').on('click', function(){
			$('.header').show();
		});
		$('.header-close').on('click', function(){
			$('.header').hide();
		});
	}
});

$(document).ready(function(){
	if ($(window).width() > 992) {
		$(window).scroll(function(){
			var sTop = $(window).scrollTop();
			var hh = $('.header').outerHeight();
			if(sTop > hh) {
				$('body').addClass('body-scrolled');
				$('.header').addClass('header-scrolled');
				$('.scrolled-menu').show();
				if($('.header').hasClass('header-scrolled-opened')) {

				} else {
					$('.header').hide();
				}
			}
			else {
				$('body').removeClass('body-scrolled');
				$('.header').removeClass('header-scrolled');
				$('.scrolled-menu').hide();
				$('.header').show();
			}
		});
	}
});

$('.logo-slider').slick({
	infinite: true,
	slidesToShow: 5,
	slidesToScroll: 5,
	prevArrow: '<button type="button" class="slick-prev"><img src="assets/templates/img/arrow-right.svg" alt=""></button>',
	nextArrow: '<button type="button" class="slick-next"><img src="assets/templates/img/arrow-right.svg" alt=""></button>',
	responsive: [
	{
		breakpoint: 992,
		settings: {
			slidesToShow: 1,
			slidesToScroll: 1
		}
	}
	]
});

$(window).resize(function() {
	if ($(window).width() > 992) {
		$('.scrolled-menu').on('click', function(){
			$('.header-scrolled').show();
			$('.header').addClass('header-scrolled-opened');
		});
		$('.header-close').on('click', function(){
			$('.header-scrolled').hide();
			$('.header').removeClass('header-scrolled-opened');
		});
		$(window).scroll(function(){
			var sTop = $(window).scrollTop();
			var hh = $('.header').outerHeight();
			if(sTop > hh) {
				$('body').addClass('body-scrolled');
				$('.header').addClass('header-scrolled');
				$('.scrolled-menu').show();
				if($('.header').hasClass('header-scrolled-opened')) {

				} else {
					$('.header').hide();
				}
			}
			else {
				$('body').removeClass('body-scrolled');
				$('.header').removeClass('header-scrolled');
				$('.scrolled-menu').hide();
				$('.header').show();
			}
		});
	}
	if ($(window).width() < 992) {
		$('.scrolled-menu').on('click', function(){
			$('.header').show();
		});
		$('.header-close').on('click', function(){
			$('.header').hide();
		});
	}
});

$(document).ready(function(){
	var brk = true;
	$(window).scroll(function(){
		$('.scrollspy-item').each(function(){
			var a = $(this).attr('id');
			var b = $(this).offset().top - 40;
			var c = $(this).outerHeight();
			var w = $(window).scrollTop();
			console.log(a);
			if ((b < w)&&(w < (b + c))) {
				if (brk = true) {
					$('a[href="#' + a + '"]').addClass('active');
					brk = false;
				}
			}
			else {
				$('a[href="#' + a + '"]').removeClass('active');
				brk = true;
			}
		});
	});
	$(".sidebar a").click(function() {
		var elementClick = $(this).attr("href")
		var destination = $(elementClick).offset().top - 20;
		jQuery("html, body").animate({
			scrollTop: destination
		}, 400);
		return false;
	});
});


$('.page-block6').slick({
	infinite: true,
	slidesToShow: 2,
	slidesToScroll: 2,
	dots: true,
	arrows: false,
	responsive: [
	{
		breakpoint: 767,
		settings: {
			slidesToShow: 1,
			slidesToScroll: 1
		}
	}
	]
});


$('[data-fancybox="gallery"]').fancybox({
	animationEffect: false
});

$('.inputmask').on('input', function() {
	$(this).val($(this).val().replace(/[A-Za-zА-Яа-яЁё]/, ''))
});
$('.first-slider').slick({
	infinite: true,
	slidesToShow: 2,
	slidesToScroll: 1,
	arrows: false,
	dots: true,
	autoplay: true,
	responsive: [
	{
		breakpoint: 992,
		settings: {
			slidesToShow: 1,
			slidesToScroll: 1
		}
	}
	]
});
$('.logo-slider').slick({
	infinite: true,
	slidesToShow: 5,
	slidesToScroll: 5,
	arrows: false,
	autoplay: true,
	responsive: [
	{
		breakpoint: 992,
		settings: {
			slidesToShow: 1,
			slidesToScroll: 1
		}
	}
	]
});

$(function(){
	let bg = document.querySelectorAll('.mouse-parallax-bg');
	for (let i = 0; i < bg.length; i++){
		window.addEventListener('mousemove', function(e) { 
			let x = e.clientX / window.innerWidth;
			let y = e.clientY / window.innerHeight;
			bg[i].style.transform = 'translate(-' + x * 50 + 'px, -' + y * 50 + 'px)';
		});
	}
});

$(function(){
	let bg1 = document.querySelectorAll('.mouse-parallax-bg1');
	for (let i = 0; i < bg1.length; i++){
		window.addEventListener('mousemove', function(e) { 
			let x = e.clientX / window.innerWidth;
			let y = e.clientY / window.innerHeight;
			bg1[i].style.transform = 'translate(-' + x * 50 + 'px, -' + y * 50 + 'px)';
		});
	}
});
$(function(){
	let bg2 = document.querySelectorAll('.mouse-parallax-bg2');
	for (let i = 0; i < bg2.length; i++){
		window.addEventListener('mousemove', function(e) { 
			let x = e.clientX / window.innerWidth;
			let y = e.clientY / window.innerHeight;
			bg2[i].style.transform = 'translate(-' + x * 50 + 'px, -' + y * 50 + 'px)';
		});
	}
});