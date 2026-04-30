<?php
/**
 * Service Class
 * Represents a service in the shopping cart
 */

class Service {
    private $serviceId;
    private $freelancerId;
    private $title;
    private $category;
    private $subcategory;
    private $price;
    private $deliveryTime;
    private $revisionsIncluded;
    private $image;
    private $freelancerName;
    private $addedTimestamp;
    
    /**
     * Constructor
     */
    public function __construct($serviceData) {
        $this->serviceId = $serviceData['service_id'];
        $this->freelancerId = $serviceData['freelancer_id'];
        $this->title = $serviceData['title'];
        $this->category = $serviceData['category'];
        $this->subcategory = $serviceData['subcategory'];
        $this->price = $serviceData['price'];
        $this->deliveryTime = $serviceData['delivery_time'];
        $this->revisionsIncluded = $serviceData['revisions_included'];
        $this->image = $serviceData['image_1'];
        $this->freelancerName = $serviceData['freelancer_name'] ?? 'Unknown';
        $this->addedTimestamp = time();
    }
    
    // Getters
    public function getServiceId() {
        return $this->serviceId;
    }
    
    public function getFreelancerId() {
        return $this->freelancerId;
    }
    
    public function getTitle() {
        return $this->title;
    }
    
    public function getCategory() {
        return $this->category;
    }
    
    public function getSubcategory() {
        return $this->subcategory;
    }
    
    public function getPrice() {
        return $this->price;
    }
    
    public function getDeliveryTime() {
        return $this->deliveryTime;
    }
    
    public function getRevisionsIncluded() {
        return $this->revisionsIncluded;
    }
    
    public function getImage() {
        return $this->image;
    }
    
    public function getFreelancerName() {
        return $this->freelancerName;
    }
    
    public function getAddedTimestamp() {
        return $this->addedTimestamp;
    }
    
    /**
     * Get formatted price with currency
     */
    public function getFormattedPrice() {
        return '$' . number_format($this->price, 2);
    }
    
    /**
     * Get formatted delivery time
     */
    public function getFormattedDelivery() {
        return $this->deliveryTime . ' days';
    }
    
    /**
     * Calculate service fee (5% of price)
     */
    public function calculateServiceFee() {
        return $this->price * 0.05;
    }
    
    /**
     * Get total price with service fee
     */
    public function getTotalWithFee() {
        return $this->price + $this->calculateServiceFee();
    }
}
?>