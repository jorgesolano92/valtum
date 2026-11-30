export class Property {
    constructor(public id: number,
                public title: string,
                public desc: string,
                public propertyType: string,
                public propertyStatus: string[],
                public city: string,
                public zipCode: string[],
                public neighborhood: string[],
                public street: string[],
                public location: Location,
                public formattedAddress: string,

                public lat: string,
                public lng: string,

                public features: string[],
                public featured: boolean,
                public priceDollar: Price,
                public priceEuro: Price,
                public bedrooms: number,
                public bathrooms: number,
                public garages: number,
                public area: Area,
                public yearBuilt: number,
                public ratingsCount: number,
                public ratingsValue: number,
                public additionalFeatures: AdditionalFeature[],
                public gallery: Gallery[],
                public plans: Plan[],
                public videos: Video[],

                public start_date: string,
                public end_date: string,
                public auction_type_id: number,
                public auction_status_id: number,
                public active_category_id: number,
                public appraisal_value: Price,
                public start_price: Price,
                public minimum_bid: Price,
                public auto:string,

                public published: string,
                public lastUpdate: string,
                public views: number){ }
}


export class Area {
    constructor(public id: number,
                public value: number,
                public unit: string){ }
}

export class AdditionalFeature {
    constructor(public id: number,
                public name: string,
                public value: string){ }
}

export class Location {
    constructor(public propertyId: number,
                public lat: number,
                public lng: number){ }
}

export class Price {
    public sale: number;
    public rent: number;
}


export class Gallery {
    constructor(public id: number,
                public small: string,
                public medium: string,
                public big: string){ }
}

export class Plan {
    constructor(public id: number,
                public name: string,
                public desc: string,
                public area: Area,
                public rooms: number,
                public baths: number,
                public image: string){ }
}

export class Video {
    constructor(public id: number,
                public name: string,
                public link: string){ }
}

export class Pagination {
    constructor(public page: number,
                public perPage: number,
                public prePage: number | null,
                public nextPage: number | null,
                public total: number,
                public totalPages: number){ }
}

export class Post {
  constructor(public guid: number,
              public title: string,
              public content: string,
              public publish_date: string,
              public status_id: number,
              public image?: string,
              public created_at?: string,
            ){ }
}
