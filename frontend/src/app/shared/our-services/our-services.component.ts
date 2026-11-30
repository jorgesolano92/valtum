import { Component, OnInit } from '@angular/core';
import { SwiperConfigInterface } from 'src/app/theme/components/swiper/swiper.module';
import { HttpClient } from '@angular/common/http';
import { PublicService } from 'src/app/api/public.service';

declare var moment: any;

@Component({
  selector: 'app-our-services',
  templateUrl: './our-services.component.html',
  styleUrls: ['./our-services.component.scss']
})
export class OurServicesComponent implements OnInit {

  public config: SwiperConfigInterface = {};
  public config_2: SwiperConfigInterface = {};
  posts: any = [];
  ratings: any = [];
  apiUrl: any = '/api/test';

  constructor(
    private http: HttpClient,
    private publicService: PublicService
  ) { }

  ngOnInit() {
    this.publicService.blogList().subscribe({
      next: (data: any) => {
        const list = data?.response || [];
        moment().locale('es');
        this.posts = list.slice(0, 5).map((post: any) => ({
          ...post,
          new_date: post.publish_date
            ? moment(post.publish_date).format('LL')
            : '',
          excerpt: post.content
            ? String(post.content).replace(/<[^>]+>/g, '').slice(0, 160) + '…'
            : ''
        }));
      },
      error: (error) => console.error('Error:', error)
    });

    this.getPlaceDetails().subscribe((data: any) => {
      this.ratings = data.reviews || [];

      const bgs = [
        'bg-card-subasta',
        'bg-card-venta',
        'bg-card-cesion'
      ];

      let i = 0;
      this.ratings.forEach((rate: any) => {
        rate.bg = bgs[i];
        if (bgs[i + 1] !== undefined) {
          i++;
        } else {
          i = 0;
        }
      });
    });
  }

  getPlaceDetails() {
    return this.http.get(`${this.apiUrl}`);
  }

  ngAfterViewInit() {
    this.config = {
      observer: true,
      slidesPerView: 3,
      spaceBetween: 16,
      keyboard: true,
      navigation: { nextEl: '.prop-next', prevEl: '.prop-prev' },
      pagination: false,
      grabCursor: true,
      loop: true,
      preloadImages: true,
      lazy: false,
      autoplay: true,
      breakpoints: {
        320: {
          slidesPerView: 1
        },
        600: {
          slidesPerView: 2
        },
        960: {
          slidesPerView: 3
        },
        1280: {
          slidesPerView: 3
        }
      }
    };

    this.config_2 = {
      observer: true,
      slidesPerView: 1,
      spaceBetween: 32,
      keyboard: true,
      navigation: { nextEl: '.prop-next', prevEl: '.prop-prev' },
      pagination: false,
      grabCursor: true,
      preloadImages: true,
      lazy: false,
      breakpoints: {
        320: {
          slidesPerView: 1
        },
        600: {
          slidesPerView: 1
        },
        960: {
          slidesPerView: 1
        },
        1280: {
          slidesPerView: 1
        }
      }
    };
  }

}
